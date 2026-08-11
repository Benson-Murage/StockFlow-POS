use std::{
    fs,
    net::TcpListener,
    path::{Path, PathBuf},
    process::{Child, Command},
    sync::Mutex,
    thread,
    time::Duration,
};
use tauri::{Manager, RunEvent};
use url::Url;

struct Server(Mutex<Option<Child>>);

fn copy_dir(source: &Path, destination: &Path) -> std::io::Result<()> {
    fs::create_dir_all(destination)?;
    for entry in fs::read_dir(source)? {
        let entry = entry?;
        let target = destination.join(entry.file_name());
        if entry.file_type()?.is_dir() {
            copy_dir(&entry.path(), &target)?;
        } else {
            fs::copy(entry.path(), target)?;
        }
    }
    Ok(())
}

fn sync_app(source: &Path, destination: &Path) -> std::io::Result<()> {
    fs::create_dir_all(destination)?;

    for entry in fs::read_dir(source)? {
        let entry = entry?;
        let name = entry.file_name();
        let target = destination.join(&name);

        if name == "storage"
            || name == ".desktop-version"
            || name == ".env"
            || name == ".env.desktop"
        {
            continue;
        }

        if name == "database" {
            fs::create_dir_all(&target)?;
            for database_entry in fs::read_dir(entry.path())? {
                let database_entry = database_entry?;
                if database_entry.file_name() == "database.sqlite" {
                    continue;
                }
                let database_target = target.join(database_entry.file_name());
                if database_entry.file_type()?.is_dir() {
                    copy_dir(&database_entry.path(), &database_target)?;
                } else {
                    fs::copy(database_entry.path(), database_target)?;
                }
            }
            continue;
        }

        if entry.file_type()?.is_dir() {
            copy_dir(&entry.path(), &target)?;
        } else {
            fs::copy(entry.path(), target)?;
        }
    }

    Ok(())
}

fn migrate_with_backup(php: &Path, app: &Path) -> Result<(), String> {
    let database = app.join("database/database.sqlite");
    let backup_dir = app.join("storage/app/backups");
    let backup = backup_dir.join("desktop-pre-update.sqlite");

    if database.is_file() {
        fs::create_dir_all(&backup_dir).map_err(|e| e.to_string())?;
        fs::copy(&database, &backup).map_err(|e| e.to_string())?;
    }

    match run(
        php,
        app,
        &["artisan", "migrate", "--force", "--no-interaction"],
    ) {
        Ok(()) => Ok(()),
        Err(error) => {
            if backup.is_file() {
                fs::copy(&backup, &database).map_err(|e| e.to_string())?;
            }

            Err(error)
        }
    }
}

fn normalize_windows_path<P: AsRef<Path>>(path: P) -> PathBuf {
    let s = path.as_ref().to_string_lossy().to_string();
    if s.starts_with("\\\\?\\") {
        PathBuf::from(s.trim_start_matches("\\\\?\\"))
    } else {
        PathBuf::from(s)
    }
}

fn run(php: &Path, app: &Path, args: &[&str]) -> Result<(), String> {
    let php = normalize_windows_path(php);
    let php_ini = php.parent().map(|p| normalize_windows_path(p.join("php.ini"))).unwrap_or_default();
    let mut cmd = Command::new(&php);
    if php_ini.exists() {
        cmd.args(["-c", &php_ini.to_string_lossy()]);
    }
    let status = cmd
        .args(args)
        .current_dir(app)
        .status()
        .map_err(|e| e.to_string())?;
    if status.success() {
        Ok(())
    } else {
        Err(format!("Laravel setup command failed: {:?}", args))
    }
}

fn free_port() -> Result<u16, String> {
    TcpListener::bind("127.0.0.1:0")
        .map_err(|e| e.to_string())
        .map(|listener| listener.local_addr().unwrap().port())
}

fn is_installation_healthy(app_dir: &Path) -> bool {
    let autoload = app_dir.join("vendor/autoload.php");
    let deprecation = app_dir.join("vendor/symfony/deprecation-contracts/function.php");
    let artisan = app_dir.join("artisan");

    if !autoload.exists() || !artisan.exists() {
        return false;
    }

    if !deprecation.exists() {
        return false;
    }

    true
}

fn main() {
    tauri::Builder::default()
        .manage(Server(Mutex::new(None)))
        .setup(|app| {
            let resource_dir = app.path().resource_dir()?;
            let payload = resource_dir.join("payload");
            let data_dir = app.path().app_data_dir()?;
            let app_dir = data_dir.join("app");
            let php = normalize_windows_path(&payload.join("runtime/php/php.exe"));
            let packaged_version = fs::read_to_string(payload.join("stockflow/.desktop-version"))?;

            if !app_dir.join(".env").exists() || !is_installation_healthy(&app_dir) {
                if app_dir.exists() {
                    fs::remove_dir_all(&app_dir).map_err(|e| e.to_string())?;
                }
                copy_dir(&payload.join("stockflow"), &app_dir)?;
                fs::create_dir_all(app_dir.join("database"))?;
                for directory in [
                    "storage/app/public",
                    "storage/framework/cache/data",
                    "storage/framework/sessions",
                    "storage/framework/views",
                    "storage/logs",
                    "bootstrap/cache",
                ] {
                    fs::create_dir_all(app_dir.join(directory))?;
                }
                let database = app_dir.join("database/database.sqlite");
                if !database.exists() {
                    fs::File::create(database)?;
                }
                fs::copy(app_dir.join(".env.desktop"), app_dir.join(".env"))?;
                run(&php, &app_dir, &["artisan", "key:generate", "--force"])?;
            } else {
                let installed_version =
                    fs::read_to_string(app_dir.join(".desktop-version")).unwrap_or_default();

                if installed_version != packaged_version {
                    sync_app(&payload.join("stockflow"), &app_dir)?;
                    migrate_with_backup(&php, &app_dir).map_err(std::io::Error::other)?;
                    fs::write(app_dir.join(".desktop-version"), packaged_version)?;
                }
            }

            let port = free_port()?;
            let url = format!("http://127.0.0.1:{}", port);
            let env_path = app_dir.join(".env");
            let env = fs::read_to_string(&env_path)?;
            let updated_env = env
                .lines()
                .map(|line| {
                    if line.starts_with("APP_URL=") {
                        format!("APP_URL={url}")
                    } else {
                        line.to_owned()
                    }
                })
                .collect::<Vec<_>>()
                .join("\n")
                + "\n";
            fs::write(env_path, updated_env)?;
            run(&php, &app_dir, &["artisan", "config:clear"])?;

            let php_ini = php.parent().map(|p| p.join("php.ini")).unwrap_or_default();
            let host_port = format!("127.0.0.1:{port}");
            let mut server_args = vec![
                "-S".to_string(),
                host_port,
                "-t".to_string(),
                "public".to_string(),
                "server.php".to_string(),
            ];
            if php_ini.exists() {
                let php_ini_str = php_ini.to_string_lossy().to_string();
                server_args.insert(0, "-c".to_string());
                server_args.insert(1, php_ini_str);
            }

            let child = Command::new(&php)
                .args(&server_args)
                .current_dir(&app_dir)
                .spawn()?;
            *app.state::<Server>().0.lock().unwrap() = Some(child);

            let window = app.get_webview_window("main").unwrap();
            for _ in 0..50 {
                if std::net::TcpStream::connect(("127.0.0.1", port)).is_ok() {
                    window.navigate(Url::parse(&url).unwrap())?;
                    break;
                }
                thread::sleep(Duration::from_millis(100));
            }
            Ok(())
        })
        .build(tauri::generate_context!())
        .expect("error while building StockFlowPOS")
        .run(|app, event| {
            if let RunEvent::Exit = event {
                if let Some(mut child) = app.state::<Server>().0.lock().unwrap().take() {
                    let _ = child.kill();
                }
            }
        });
}

#[tauri::command]
fn close_app(window: tauri::Window) {
    let _ = window.close();
}
