import React, { useEffect } from 'react';
import { Box, Button, Grid, MenuItem, Paper, TextField, Typography, FormControlLabel, Switch } from '@mui/material';

const PosLayoutSetting = ({ handleSubmit, settingFormData, handleChange, setSettingFormData, settings }) => {
    const parsed = (key) => {
        try {
            return JSON.parse(settings[key] || '{}');
        } catch {
            return {};
        }
    };

    const posLayout = parsed('pos_layout');

    useEffect(() => {
        setSettingFormData(prev => ({
            ...prev,
            product_grid_columns: posLayout.product_grid_columns || '3',
            cart_position: posLayout.cart_position || 'right',
            button_size: posLayout.button_size || 'medium',
            show_customer_panel: posLayout.show_customer_panel ?? 'on',
            show_search_bar: posLayout.show_search_bar ?? 'on',
            show_product_images: posLayout.show_product_images ?? 'on',
            show_category_filters: posLayout.show_category_filters ?? 'on',
            cart_view_mode: posLayout.cart_view_mode || 'detailed',
            large_text_mode: posLayout.large_text_mode || 'off',
        }));
    }, [settings.pos_layout]);

    return (
        <form onSubmit={handleSubmit} method="post">
            <input type="hidden" name="setting_type" value={'pos_layout'} />
            <Box sx={{ justifyContent: "center", alignItems: "center", width: "100%", display: "flex", flexDirection: "column" }}>
                <Grid container spacing={2} width={{ xs: "100%", sm: "60%" }}>
                    <Paper sx={{ padding: 3, marginBottom: "1rem", width: '100%' }}>
                        <Typography variant="h6" sx={{ mb: 2, fontWeight: 600 }}>
                            Product Display
                        </Typography>
                        <Grid size={12} container spacing={2}>
                            <Grid size={{ xs: 12, sm: 6 }}>
                                <TextField
                                    fullWidth
                                    select
                                    variant="outlined"
                                    label="Product Grid Columns"
                                    name="product_grid_columns"
                                    value={settingFormData.product_grid_columns || '3'}
                                    onChange={handleChange}
                                >
                                    <MenuItem value="2">2 Columns</MenuItem>
                                    <MenuItem value="3">3 Columns</MenuItem>
                                    <MenuItem value="4">4 Columns</MenuItem>
                                    <MenuItem value="5">5 Columns</MenuItem>
                                    <MenuItem value="list">List View</MenuItem>
                                </TextField>
                            </Grid>
                            <Grid size={{ xs: 12, sm: 6 }}>
                                <TextField
                                    fullWidth
                                    select
                                    variant="outlined"
                                    label="Button Size"
                                    name="button_size"
                                    value={settingFormData.button_size || 'medium'}
                                    onChange={handleChange}
                                >
                                    <MenuItem value="small">Small</MenuItem>
                                    <MenuItem value="medium">Medium</MenuItem>
                                    <MenuItem value="large">Large</MenuItem>
                                    <MenuItem value="xlarge">Extra Large</MenuItem>
                                </TextField>
                            </Grid>
                        </Grid>
                    </Paper>

                    <Paper sx={{ padding: 3, marginBottom: "1rem", width: '100%' }}>
                        <Typography variant="h6" sx={{ mb: 2, fontWeight: 600 }}>
                            Layout & Visibility
                        </Typography>
                        <Grid size={12} container spacing={2}>
                            <Grid size={{ xs: 12, sm: 6 }}>
                                <TextField
                                    fullWidth
                                    select
                                    variant="outlined"
                                    label="Cart Position"
                                    name="cart_position"
                                    value={settingFormData.cart_position || 'right'}
                                    onChange={handleChange}
                                >
                                    <MenuItem value="left">Left Sidebar</MenuItem>
                                    <MenuItem value="right">Right Sidebar</MenuItem>
                                    <MenuItem value="bottom">Bottom Panel</MenuItem>
                                </TextField>
                            </Grid>
                            <Grid size={{ xs: 12, sm: 6 }}>
                                <TextField
                                    fullWidth
                                    select
                                    variant="outlined"
                                    label="Cart View Mode"
                                    name="cart_view_mode"
                                    value={settingFormData.cart_view_mode || 'detailed'}
                                    onChange={handleChange}
                                >
                                    <MenuItem value="compact">Compact</MenuItem>
                                    <MenuItem value="detailed">Detailed</MenuItem>
                                </TextField>
                            </Grid>
                            <Grid size={{ xs: 12, sm: 6 }}>
                                <FormControlLabel
                                    control={
                                        <Switch
                                            name="show_customer_panel"
                                            checked={settingFormData.show_customer_panel === 'on'}
                                            onChange={handleChange}
                                        />
                                    }
                                    label="Show Customer Panel"
                                />
                            </Grid>
                            <Grid size={{ xs: 12, sm: 6 }}>
                                <FormControlLabel
                                    control={
                                        <Switch
                                            name="show_search_bar"
                                            checked={settingFormData.show_search_bar === 'on'}
                                            onChange={handleChange}
                                        />
                                    }
                                    label="Show Search Bar"
                                />
                            </Grid>
                            <Grid size={{ xs: 12, sm: 6 }}>
                                <FormControlLabel
                                    control={
                                        <Switch
                                            name="show_product_images"
                                            checked={settingFormData.show_product_images === 'on'}
                                            onChange={handleChange}
                                        />
                                    }
                                    label="Show Product Images"
                                />
                            </Grid>
                            <Grid size={{ xs: 12, sm: 6 }}>
                                <FormControlLabel
                                    control={
                                        <Switch
                                            name="show_category_filters"
                                            checked={settingFormData.show_category_filters === 'on'}
                                            onChange={handleChange}
                                        />
                                    }
                                    label="Show Category Filters"
                                />
                            </Grid>
                            <Grid size={{ xs: 12, sm: 6 }}>
                                <FormControlLabel
                                    control={
                                        <Switch
                                            name="large_text_mode"
                                            checked={settingFormData.large_text_mode === 'on'}
                                            onChange={handleChange}
                                        />
                                    }
                                    label="Large Text Mode (Accessibility)"
                                />
                            </Grid>
                        </Grid>
                    </Paper>

                    <Grid size={12} sx={{ display: "flex", justifyContent: "flex-end" }}>
                        <Button type="submit" variant="outlined" size="large" color="success" fullWidth>
                            UPDATE LAYOUT
                        </Button>
                    </Grid>
                </Grid>
            </Box>
        </form>
    );
};

export default PosLayoutSetting;
