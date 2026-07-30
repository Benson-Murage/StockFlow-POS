import React, { useState, useEffect } from 'react';
import { Box, Button, Grid, Paper, TextField, Typography, IconButton, MenuItem } from '@mui/material';
import AddIcon from '@mui/icons-material/Add';
import DeleteIcon from '@mui/icons-material/Delete';

const CustomFieldsSetting = ({ handleSubmit, settingFormData, handleChange, setSettingFormData, settings }) => {
    const [customFields, setCustomFields] = useState(() => {
        try {
            return JSON.parse(settings.custom_fields || '[]');
        } catch {
            return [];
        }
    });

    const addField = () => {
        setCustomFields([...customFields, {
            entity: 'products',
            field_label: '',
            field_name: '',
            field_type: 'text',
            field_required: 'no'
        }]);
    };

    const removeField = (index) => {
        setCustomFields(customFields.filter((_, i) => i !== index));
    };

    const updateField = (index, field, value) => {
        const updated = [...customFields];
        updated[index] = { ...updated[index], [field]: value };
        setCustomFields(updated);
    };

    return (
        <form onSubmit={handleSubmit} method="post">
            <input type="hidden" name="setting_type" value="custom_fields" />
            <input type="hidden" name="custom_fields" value={JSON.stringify(customFields)} />
            <Box sx={{ justifyContent: "center", alignItems: "center", width: "100%", display: "flex", flexDirection: "column" }}>
                <Grid container spacing={2} width={{ xs: "100%", sm: "60%" }}>
                    <Grid size={{ xs: 12 }}>
                        <Paper sx={{ padding: 3, marginBottom: "1rem", width: '100%' }}>
                            <Typography variant="h6" sx={{ mb: 2, fontWeight: 600 }}>
                                Field Definitions
                            </Typography>
                            <Typography variant="body2" color="text.secondary" sx={{ mb: 2 }}>
                                Define custom fields for products, contacts, sales, and purchases. Use the <code>meta_data</code> column to store values dynamically.
                            </Typography>
                            {customFields.map((field, idx) => (
                                <Grid size={12} container spacing={2} key={idx} sx={{ mb: 2, p: 2, border: '1px solid #e0e0e0', borderRadius: 1, alignItems: 'center' }}>
                                    <Grid size={{ xs: 12, sm: 3 }}>
                                        <TextField
                                            fullWidth
                                            size="small"
                                            select
                                            label="Entity"
                                            value={field.entity}
                                            onChange={(e) => updateField(idx, 'entity', e.target.value)}
                                        >
                                            <MenuItem value="products">Products</MenuItem>
                                            <MenuItem value="contacts">Contacts</MenuItem>
                                            <MenuItem value="sales">Sales</MenuItem>
                                            <MenuItem value="purchases">Purchases</MenuItem>
                                            <MenuItem value="batches">Batches</MenuItem>
                                        </TextField>
                                    </Grid>
                                    <Grid size={{ xs: 12, sm: 3 }}>
                                        <TextField
                                            fullWidth
                                            size="small"
                                            label="Field Label"
                                            value={field.field_label}
                                            onChange={(e) => updateField(idx, 'field_label', e.target.value)}
                                            placeholder="e.g. Warranty Period"
                                        />
                                    </Grid>
                                    <Grid size={{ xs: 12, sm: 2 }}>
                                        <TextField
                                            fullWidth
                                            size="small"
                                            label="Field Name"
                                            value={field.field_name}
                                            onChange={(e) => updateField(idx, 'field_name', e.target.value)}
                                            placeholder="e.g. warranty_months"
                                        />
                                    </Grid>
                                    <Grid size={{ xs: 12, sm: 2 }}>
                                        <TextField
                                            fullWidth
                                            size="small"
                                            select
                                            label="Field Type"
                                            value={field.field_type}
                                            onChange={(e) => updateField(idx, 'field_type', e.target.value)}
                                        >
                                            <MenuItem value="text">Text</MenuItem>
                                            <MenuItem value="number">Number</MenuItem>
                                            <MenuItem value="date">Date</MenuItem>
                                            <MenuItem value="select">Dropdown</MenuItem>
                                            <MenuItem value="checkbox">Checkbox</MenuItem>
                                            <MenuItem value="url">URL</MenuItem>
                                        </TextField>
                                    </Grid>
                                    <Grid size={{ xs: 12, sm: 2 }}>
                                        <TextField
                                            fullWidth
                                            size="small"
                                            select
                                            label="Required?"
                                            value={field.field_required}
                                            onChange={(e) => updateField(idx, 'field_required', e.target.value)}
                                        >
                                            <MenuItem value="yes">Yes</MenuItem>
                                            <MenuItem value="no">No</MenuItem>
                                        </TextField>
                                    </Grid>
                                    <Grid size={{ xs: 12, sm: 1 }} sx={{ display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
                                        <IconButton onClick={() => removeField(idx)} color="error" size="small">
                                            <DeleteIcon />
                                        </IconButton>
                                    </Grid>
                                </Grid>
                            ))}
                            <Button
                                variant="outlined"
                                startIcon={<AddIcon />}
                                onClick={addField}
                                sx={{ mt: 2 }}
                            >
                                Add Field
                            </Button>
                        </Paper>
                    </Grid>
                    <Grid size={12} sx={{ display: "flex", justifyContent: "flex-end" }}>
                        <Button type="submit" variant="outlined" size="large" color="success" fullWidth>
                            UPDATE CUSTOM FIELDS
                        </Button>
                    </Grid>
                </Grid>
            </Box>
        </form>
    );
};

export default CustomFieldsSetting;
