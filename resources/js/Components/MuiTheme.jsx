import { createTheme, ThemeProvider as MuiThemeProvider } from '@mui/material/styles';
import { useEffect, useState } from 'react';
import { CssBaseline } from '@mui/material';

export default function MuiTheme({ children }) {
    const [isDark, setIsDark] = useState(() => document.body.classList.contains('dark'));

    useEffect(() => {
        const observer = new MutationObserver(() => {
            setIsDark(document.body.classList.contains('dark'));
        });
        observer.observe(document.body, { attributes: true, attributeFilter: ['class'] });
        return () => observer.disconnect();
    }, []);

    const muiTheme = createTheme({
        palette: {
            mode: isDark ? 'dark' : 'light',
            primary: {
                main: '#1976d2',
            },
            background: {
                default: isDark ? '#121212' : '#f5f5f5',
                paper: isDark ? '#1e1e1e' : '#ffffff',
            },
        },
        typography: {
            fontFamily: '"Roboto", "Helvetica", "Arial", sans-serif',
        },
        components: {
            MuiDataGrid: {
                styleOverrides: {
                    root: {
                        border: 'none',
                        backgroundColor: isDark ? '#1e1e1e' : '#ffffff',
                        '& .MuiDataGrid-cell': {
                            borderBottom: isDark ? '1px solid #333' : '1px solid #e0e0e0',
                            color: isDark ? '#e0e0e0' : '#333',
                        },
                        '& .MuiDataGrid-columnHeaders': {
                            backgroundColor: isDark ? '#2d2d2d' : '#f5f5f5',
                            color: isDark ? '#fff' : '#333',
                        },
                        '& .MuiDataGrid-row:hover': {
                            backgroundColor: isDark ? '#2a2a2a' : '#f5f5f5',
                        },
                        '& .MuiDataGrid-footerContainer': {
                            backgroundColor: isDark ? '#1e1e1e' : '#ffffff',
                            borderTop: isDark ? '1px solid #333' : '1px solid #e0e0e0',
                        },
                        '& .MuiDataGrid-selectedRowCount': {
                            color: isDark ? '#fff' : '#333',
                        },
                        '& .MuiTablePagination-root': {
                            color: isDark ? '#e0e0e0' : '#333',
                        },
                    },
                },
            },
            MuiPaper: {
                styleOverrides: {
                    root: {
                        backgroundImage: 'none',
                    },
                },
            },
            MuiAppBar: {
                styleOverrides: {
                    root: {
                        backgroundColor: isDark ? '#1e1e1e' : '#1976d2',
                    },
                },
            },
            MuiDrawer: {
                styleOverrides: {
                    paper: {
                        backgroundColor: isDark ? '#1a1a1a' : '#ffffff',
                    },
                },
            },
            MuiListItemButton: {
                styleOverrides: {
                    root: {
                        '&.Mui-selected': {
                            backgroundColor: '#1976d2',
                            color: 'white',
                            '&:hover': {
                                backgroundColor: '#1565c0',
                            },
                        },
                    },
                },
            },
        },
    });

    return (
        <MuiThemeProvider theme={muiTheme}>
            <CssBaseline />
            {children}
        </MuiThemeProvider>
    );
}