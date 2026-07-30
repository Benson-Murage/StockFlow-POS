import React, { useEffect } from 'react';
import { Box, Button, Grid, MenuItem, Paper, TextField, Typography } from '@mui/material';

const ThemeSetting = ({ handleSubmit, settingFormData, handleChange, setSettingFormData, settings }) => {
    const parsed = (key) => {
        try {
            const obj = JSON.parse(settings[key] || '{}');
            return obj;
        } catch {
            return {};
        }
    };

    const themeSettings = parsed('theme_settings');

    const resetToDefaults = () => {
        setSettingFormData(prev => ({
            ...prev,
            primary_color: '#1976d2',
            secondary_color: '#dc004e',
            accent_color: '#f50057',
            font_family: 'Arial, sans-serif',
            dark_mode: 'off',
            layout_density: 'comfortable',
        }));
    };

    useEffect(() => {
        setSettingFormData(prev => ({
            ...prev,
            primary_color: themeSettings.primary_color || '#1976d2',
            secondary_color: themeSettings.secondary_color || '#dc004e',
            accent_color: themeSettings.accent_color || '#f50057',
            font_family: themeSettings.font_family || 'Arial, sans-serif',
            dark_mode: themeSettings.dark_mode || 'off',
            layout_density: themeSettings.layout_density || 'comfortable',
        }));
    }, [settings.theme_settings]);

    return (
        <form onSubmit={handleSubmit} method="post">
            <input type="hidden" name="setting_type" value={'theme_settings'} />
            <Box sx={{ justifyContent: "center", alignItems: "center", width: "100%", display: "flex", flexDirection: "column" }}>
                <Grid container spacing={2} width={{ xs: "100%", sm: "60%" }}>
                    <Paper sx={{ padding: 3, marginBottom: "1rem", width: '100%' }}>
                        <Typography variant="h6" sx={{ mb: 2, fontWeight: 600 }}>
                            Theme Colors
                        </Typography>
                        <Grid size={12} container spacing={2}>
                            <Grid size={{ xs: 12, sm: 6, md: 4 }}>
                                <TextField
                                    fullWidth
                                    variant="outlined"
                                    label="Primary Color"
                                    name="primary_color"
                                    type="color"
                                    value={settingFormData.primary_color || '#1976d2'}
                                    onChange={handleChange}
                                    sx={{ height: 50 }}
                                />
                            </Grid>
                            <Grid size={{ xs: 12, sm: 6, md: 4 }}>
                                <TextField
                                    fullWidth
                                    variant="outlined"
                                    label="Secondary Color"
                                    name="secondary_color"
                                    type="color"
                                    value={settingFormData.secondary_color || '#dc004e'}
                                    onChange={handleChange}
                                    sx={{ height: 50 }}
                                />
                            </Grid>
                            <Grid size={{ xs: 12, sm: 6, md: 4 }}>
                                <TextField
                                    fullWidth
                                    variant="outlined"
                                    label="Accent Color"
                                    name="accent_color"
                                    type="color"
                                    value={settingFormData.accent_color || '#f50057'}
                                    onChange={handleChange}
                                    sx={{ height: 50 }}
                                />
                            </Grid>
                        </Grid>
                    </Paper>

                    <Paper sx={{ padding: 3, marginBottom: "1rem", width: '100%' }}>
                        <Typography variant="h6" sx={{ mb: 2, fontWeight: 600 }}>
                            Appearance
                        </Typography>
                        <Grid size={12} container spacing={2}>
                            <Grid size={{ xs: 12, sm: 6 }}>
                                <TextField
                                    fullWidth
                                    select
                                    variant="outlined"
                                    label="Font Family"
                                    name="font_family"
                                    value={settingFormData.font_family || 'Arial, sans-serif'}
                                    onChange={handleChange}
                                >
                                    <MenuItem value="Arial, sans-serif">Arial</MenuItem>
                                    <MenuItem value="'Helvetica Neue', Arial, sans-serif">Helvetica</MenuItem>
                                    <MenuItem value="'Times New Roman', serif">Times New Roman</MenuItem>
                                    <MenuItem value="Georgia, serif">Georgia</MenuItem>
                                    <MenuItem value="'Courier New', monospace">Courier New</MenuItem>
                                    <MenuItem value="Verdana, sans-serif">Verdana</MenuItem>
                                    <MenuItem value="'Segoe UI', Tahoma, Geneva, Verdana, sans-serif">Segoe UI</MenuItem>
                                </TextField>
                            </Grid>
                            <Grid size={{ xs: 12, sm: 6 }}>
                                <TextField
                                    fullWidth
                                    select
                                    variant="outlined"
                                    label="Layout Density"
                                    name="layout_density"
                                    value={settingFormData.layout_density || 'comfortable'}
                                    onChange={handleChange}
                                >
                                    <MenuItem value="compact">Compact</MenuItem>
                                    <MenuItem value="comfortable">Comfortable</MenuItem>
                                    <MenuItem value="spacious">Spacious</MenuItem>
                                </TextField>
                            </Grid>
                            <Grid size={{ xs: 12, sm: 6 }}>
                                <TextField
                                    fullWidth
                                    select
                                    variant="outlined"
                                    label="Dark Mode"
                                    name="dark_mode"
                                    value={settingFormData.dark_mode || 'off'}
                                    onChange={handleChange}
                                >
                                    <MenuItem value="on">On</MenuItem>
                                    <MenuItem value="off">Off</MenuItem>
                                    <MenuItem value="system">System Default</MenuItem>
                                </TextField>
                            </Grid>
                        </Grid>
                    </Paper>

                    <Grid size={12} sx={{ display: "flex", justifyContent: "flex-end", gap: 1 }}>
                        <Button
                            variant="outlined"
                            size="large"
                            color="secondary"
                            onClick={resetToDefaults}
                            sx={{ flex: 1 }}
                        >
                            RESET DEFAULTS
                        </Button>
                        <Button type="submit" variant="outlined" size="large" color="success" sx={{ flex: 1 }}>
                            UPDATE THEME
                        </Button>
                    </Grid>
                </Grid>
            </Box>
        </form>
    );
};

export default ThemeSetting;
