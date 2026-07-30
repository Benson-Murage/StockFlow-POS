import React, { useEffect } from 'react';
import { Box, Button, Grid, MenuItem, Paper, TextField, Typography, Switch, FormControlLabel } from '@mui/material';

const MultiCurrencySetting = ({ handleSubmit, settingFormData, handleChange, setSettingFormData, settings }) => {
    const parsed = (key) => {
        try {
            return JSON.parse(settings[key] || '{}');
        } catch {
            return {};
        }
    };

    const multiCurrency = parsed('multi_currency');

    useEffect(() => {
        setSettingFormData(prev => ({
            ...prev,
            base_currency: multiCurrency.base_currency || 'KSh',
            base_currency_code: multiCurrency.base_currency_code || 'KES',
            base_currency_symbol: multiCurrency.base_currency_symbol || 'KSh',
            exchange_rate_source: multiCurrency.exchange_rate_source || 'manual',
            auto_update_rates: multiCurrency.auto_update_rates ?? 'off',
            show_original_price: multiCurrency.show_original_price ?? 'off',
        }));
    }, [settings.multi_currency]);

    const currencies = [
        { code: 'KES', name: 'Kenyan Shilling', symbol: 'KSh' },
        { code: 'USD', name: 'US Dollar', symbol: '$' },
        { code: 'EUR', name: 'Euro', symbol: '€' },
        { code: 'GBP', name: 'British Pound', symbol: '£' },
        { code: 'INR', name: 'Indian Rupee', symbol: '₹' },
        { code: 'TZS', name: 'Tanzanian Shilling', symbol: 'TSh' },
        { code: 'UGX', name: 'Ugandan Shilling', symbol: 'USh' },
        { code: 'ZAR', name: 'South African Rand', symbol: 'R' },
    ];

    return (
        <form onSubmit={handleSubmit} method="post">
            <input type="hidden" name="setting_type" value={'multi_currency'} />
            <Box sx={{ justifyContent: "center", alignItems: "center", width: "100%", display: "flex", flexDirection: "column" }}>
                <Grid container spacing={2} width={{ xs: "100%", sm: "60%" }}>
                    <Paper sx={{ padding: 3, marginBottom: "1rem", width: '100%' }}>
                        <Typography variant="h6" sx={{ mb: 2, fontWeight: 600 }}>
                            Base Currency
                        </Typography>
                        <Grid size={12} container spacing={2}>
                            <Grid size={{ xs: 12, sm: 6 }}>
                                <TextField
                                    fullWidth
                                    select
                                    variant="outlined"
                                    label="Base Currency Code"
                                    name="base_currency_code"
                                    value={settingFormData.base_currency_code || 'KES'}
                                    onChange={handleChange}
                                >
                                    {currencies.map((c) => (
                                        <MenuItem key={c.code} value={c.code}>{c.code} - {c.name}</MenuItem>
                                    ))}
                                </TextField>
                            </Grid>
                            <Grid size={{ xs: 12, sm: 6 }}>
                                <TextField
                                    fullWidth
                                    variant="outlined"
                                    label="Currency Symbol"
                                    name="base_currency_symbol"
                                    value={settingFormData.base_currency_symbol || 'KSh'}
                                    onChange={handleChange}
                                />
                            </Grid>
                        </Grid>
                    </Paper>

                    <Paper sx={{ padding: 3, marginBottom: "1rem", width: '100%' }}>
                        <Typography variant="h6" sx={{ mb: 2, fontWeight: 600 }}>
                            Exchange Rates
                        </Typography>
                        <Grid size={12} container spacing={2}>
                            <Grid size={{ xs: 12, sm: 6 }}>
                                <TextField
                                    fullWidth
                                    select
                                    variant="outlined"
                                    label="Rate Source"
                                    name="exchange_rate_source"
                                    value={settingFormData.exchange_rate_source || 'manual'}
                                    onChange={handleChange}
                                >
                                    <MenuItem value="manual">Manual Entry</MenuItem>
                                    <MenuItem value="api">Auto (API)</MenuItem>
                                </TextField>
                            </Grid>
                            <Grid size={{ xs: 12, sm: 6 }}>
                                <FormControlLabel
                                    control={
                                        <Switch
                                            name="auto_update_rates"
                                            checked={settingFormData.auto_update_rates === 'on'}
                                            onChange={handleChange}
                                        />
                                    }
                                    label="Auto Update Rates Daily"
                                />
                            </Grid>
                            <Grid size={{ xs: 12 }}>
                                <FormControlLabel
                                    control={
                                        <Switch
                                            name="show_original_price"
                                            checked={settingFormData.show_original_price === 'on'}
                                            onChange={handleChange}
                                        />
                                    }
                                    label="Show Original Price with Exchange Rate"
                                />
                            </Grid>
                        </Grid>
                    </Paper>

                    <Grid size={12} sx={{ display: "flex", justifyContent: "flex-end" }}>
                        <Button type="submit" variant="outlined" size="large" color="success" fullWidth>
                            UPDATE MULTI-CURRENCY SETTINGS
                        </Button>
                    </Grid>
                </Grid>
            </Box>
        </form>
    );
};

export default MultiCurrencySetting;
