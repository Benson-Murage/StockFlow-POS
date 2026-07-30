import React, { useEffect } from 'react';
import { Box, Button, Grid, Paper, TextField, Typography, IconButton } from '@mui/material';
import CloseIcon from '@mui/icons-material/Close';
import DeleteIcon from '@mui/icons-material/Delete';

const shortcutsData = [
    { key: 'F2', action: 'Apply Discount', label: 'Apply Discount' },
    { key: 'F3', action: 'Hold Sale', label: 'Hold Sale' },
    { key: 'F4', action: 'Resume Sale', label: 'Resume Sale' },
    { key: 'F5', action: 'Quick Payment', label: 'Quick Payment' },
    { key: 'F7', action: 'Search Product', label: 'Search Product' },
    { key: 'F8', action: 'New Customer', label: 'New Customer' },
    { key: 'F9', action: 'Toggle Payments', label: 'Toggle Payments' },
    { key: 'F10', action: 'Checkout', label: 'Checkout' },
    { key: 'Ctrl+S', action: 'Complete Sale', label: 'Complete Sale' },
    { key: 'Ctrl+N', action: 'New Customer', label: 'New Customer' },
    { key: 'Esc', action: 'Clear Cart', label: 'Clear Cart' },
    { key: 'Ctrl+P', action: 'Print Receipt', label: 'Print Receipt' },
];

const KeyboardShortcutSetting = ({ handleSubmit, settingFormData, handleChange, setSettingFormData, settings }) => {
    const [shortcuts, setShortcuts] = React.useState([]);

    useEffect(() => {
        try {
            const parsed = JSON.parse(settings.keyboard_shortcuts || '[]');
            if (Array.isArray(parsed) && parsed.length > 0) {
                setShortcuts(parsed);
            } else {
                setShortcuts(shortcutsData);
            }
        } catch {
            setShortcuts(shortcutsData);
        }
    }, [settings.keyboard_shortcuts]);

    const handleShortcutChange = (index, field, value) => {
        const updated = [...shortcuts];
        updated[index] = { ...updated[index], [field]: value };
        setShortcuts(updated);
    };

    const addShortcut = () => {
        setShortcuts([...shortcuts, { key: '', action: 'Custom', label: 'Custom Action' }]);
    };

    const removeShortcut = (index) => {
        const updated = shortcuts.filter((_, i) => i !== index);
        setShortcuts(updated);
    };

    const prepareSubmit = (e) => {
        e.preventDefault();
        const formData = new FormData(e.target);
        formData.set('shortcuts', JSON.stringify(shortcuts));
        handleSubmit({ ...e, currentTarget: formData });
    };

    return (
        <form onSubmit={prepareSubmit} method="post">
            <input type="hidden" name="setting_type" value={'keyboard_shortcuts'} />
            <input type="hidden" name="shortcuts" value={JSON.stringify(shortcuts)} />
            <Box sx={{ justifyContent: "center", alignItems: "center", width: "100%", display: "flex", flexDirection: "column" }}>
                <Grid container spacing={2} width={{ xs: "100%", sm: "80%" }}>
                    <Paper sx={{ padding: 3, marginBottom: "1rem", width: '100%' }}>
                        <Box display="flex" justifyContent="space-between" alignItems="center" mb={2}>
                            <Typography variant="h6" sx={{ fontWeight: 600 }}>
                                POS Keyboard Shortcuts
                            </Typography>
                            <Button variant="outlined" size="small" startIcon={<CloseIcon />} onClick={addShortcut}>
                                ADD SHORTCUT
                            </Button>
                        </Box>
                        <Grid size={12} container spacing={2}>
                            <Grid size={12}>
                                <Paper variant="outlined" sx={{ p: 1 }}>
                                    <Grid container spacing={2}>
                                        <Grid size={{ xs: 3 }}><Typography variant="subtitle2" fontWeight="bold">Key</Typography></Grid>
                                        <Grid size={{ xs: 5 }}><Typography variant="subtitle2" fontWeight="bold">Action</Typography></Grid>
                                        <Grid size={{ xs: 4 }}><Typography variant="subtitle2" fontWeight="bold">Label</Typography></Grid>
                                    </Grid>
                                </Paper>
                            </Grid>
                            {shortcuts.map((shortcut, index) => (
                                <Grid size={12} key={index}>
                                    <Paper variant="outlined" sx={{ p: 1, display: 'flex', alignItems: 'center', gap: 1 }}>
                                        <Grid size={{ xs: 3 }}>
                                            <TextField
                                                size="small"
                                                fullWidth
                                                value={shortcut.key}
                                                onChange={(e) => handleShortcutChange(index, 'key', e.target.value)}
                                                placeholder="e.g. F2, Ctrl+S"
                                            />
                                        </Grid>
                                        <Grid size={{ xs: 5 }}>
                                            <TextField
                                                size="small"
                                                fullWidth
                                                value={shortcut.action}
                                                onChange={(e) => handleShortcutChange(index, 'action', e.target.value)}
                                            />
                                        </Grid>
                                        <Grid size={{ xs: 3 }}>
                                            <TextField
                                                size="small"
                                                fullWidth
                                                value={shortcut.label}
                                                onChange={(e) => handleShortcutChange(index, 'label', e.target.value)}
                                            />
                                        </Grid>
                                        <Grid size={{ xs: 1 }}>
                                            <IconButton size="small" color="error" onClick={() => removeShortcut(index)}>
                                                <DeleteIcon fontSize="small" />
                                            </IconButton>
                                        </Grid>
                                    </Paper>
                                </Grid>
                            ))}
                        </Grid>
                    </Paper>
                    <Grid size={12} sx={{ display: "flex", justifyContent: "flex-end" }}>
                        <Button type="submit" variant="outlined" size="large" color="success" fullWidth>
                            UPDATE SHORTCUTS
                        </Button>
                    </Grid>
                </Grid>
            </Box>
        </form>
    );
};

export default KeyboardShortcutSetting;
