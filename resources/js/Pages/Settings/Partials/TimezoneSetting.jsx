import React, { useEffect } from 'react';
import { Box, Button, Grid, TextField, Typography, Paper, MenuItem } from '@mui/material';

const TimezoneSetting = ({ handleSubmit, settingFormData, handleChange, setSettingFormData, settings }) => {
    const parsed = (key) => {
        try {
            return JSON.parse(settings[key] || '{}');
        } catch {
            return {};
        }
    };

    const timezoneSettings = parsed('timezone');

    useEffect(() => {
        setSettingFormData(prev => ({
            ...prev,
            app_timezone: timezoneSettings.app_timezone || 'Africa/Nairobi',
            user_timezone: timezoneSettings.user_timezone || 'browser',
            auto_detect_timezone: timezoneSettings.auto_detect_timezone ?? 'on',
        }));
    }, [settings.timezone]);

    const timezones = [
        { value: 'Africa/Nairobi', label: 'East Africa Time (EAT) - Nairobi' },
        { value: 'Africa/Lagos', label: 'West Africa Time (WAT) - Lagos' },
        { value: 'Africa/Cairo', label: 'Egypt Standard Time (EET) - Cairo' },
        { value: 'Africa/Johannesburg', label: 'South Africa Time (SAST) - Johannesburg' },
        { value: 'UTC', label: 'UTC (Coordinated Universal Time)' },
        { value: 'Europe/London', label: 'Greenwich Mean Time (GMT) - London' },
        { value: 'America/New_York', label: 'Eastern Time (ET) - New York' },
        { value: 'America/Los_Angeles', label: 'Pacific Time (PT) - Los Angeles' },
        { value: 'Asia/Dubai', label: 'Gulf Standard Time (GST) - Dubai' },
        { value: 'Asia/Kolkata', label: 'India Standard Time (IST) - Mumbai' },
        { value: 'Asia/Singapore', label: 'Singapore Time (SGT)' },
        { value: 'Australia/Sydney', label: 'Australian Eastern Time (AET) - Sydney' },
    ];

    return (
        <form onSubmit={handleSubmit} method="post">
            <input type="hidden" name="setting_type" value={'timezone'} />
            <Box sx={{ justifyContent: "center", alignItems: "center", width: "100%", display: "flex", flexDirection: "column" }}>
                <Grid container spacing={2} width={{ xs: "100%", sm: "60%" }}>
                    <Paper sx={{ padding: 3, marginBottom: "1rem", width: '100%' }}>
                        <Typography variant="h6" sx={{ mb: 2, fontWeight: 600 }}>
                            Timezone Configuration
                        </Typography>
                        <Grid size={12} container spacing={2}>
                            <Grid size={{ xs: 12, sm: 6 }}>
                                <TextField
                                    fullWidth
                                    select
                                    variant="outlined"
                                    label="Application Timezone"
                                    name="app_timezone"
                                    value={settingFormData.app_timezone || 'Africa/Nairobi'}
                                    onChange={handleChange}
                                    helperText="Used for displaying dates and times"
                                >
                                    {timezones.map((tz) => (
                                        <MenuItem key={tz.value} value={tz.value}>{tz.label}</MenuItem>
                                    ))}
                                </TextField>
                            </Grid>
                            <Grid size={{ xs: 12, sm: 6 }}>
                                <TextField
                                    fullWidth
                                    select
                                    variant="outlined"
                                    label="User Timezone Preference"
                                    name="user_timezone"
                                    value={settingFormData.user_timezone || 'browser'}
                                    onChange={handleChange}
                                    helperText="Override timezone per user"
                                >
                                    <MenuItem value="browser">Browser Default</MenuItem>
                                    <MenuItem value="app">Same as Application</MenuItem>
                                </TextField>
                            </Grid>
                            <Grid size={{ xs: 12 }}>
                                <Typography variant="body2" color="text.secondary" sx={{ mb: 1 }}>
                                    Auto-detect will use the browser's timezone if user preference is set to browser.
                                </Typography>
                            </Grid>
                        </Grid>
                    </Paper>

                    <Grid size={12} sx={{ display: "flex", justifyContent: "flex-end" }}>
                        <Button type="submit" variant="outlined" size="large" color="success" fullWidth>
                            UPDATE TIMEZONE SETTINGS
                        </Button>
                    </Grid>
                </Grid>
            </Box>
        </form>
    );
};

export default TimezoneSetting;
