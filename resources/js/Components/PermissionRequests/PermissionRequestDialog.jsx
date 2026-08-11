import React, { useState } from 'react';
import { Dialog, DialogTitle, DialogContent, DialogContentText, DialogActions, Button, TextField, FormControl, InputLabel, Select, MenuItem, Snackbar, Alert } from '@mui/material';

export default function PermissionRequestDialog({ open, onClose, permission, availablePermissions, onSubmit }) {
    const [reason, setReason] = useState('');
    const [durationMinutes, setDurationMinutes] = useState(60);
    const [snackbar, setSnackbar] = useState({ open: false, message: '', severity: 'success' });

    const handleSubmit = () => {
        if (!permission) return;
        onSubmit({
            permission_name: permission,
            reason: reason || 'No reason provided',
            duration_minutes: durationMinutes,
        });
        setReason('');
        setDurationMinutes(60);
        onClose();
        setSnackbar({ open: true, message: 'Permission request submitted', severity: 'success' });
    };

    return (
        <>
            <Dialog open={open} onClose={onClose} maxWidth="sm" fullWidth>
                <DialogTitle>Request Access</DialogTitle>
                <DialogContent>
                    <DialogContentText sx={{ mb: 2 }}>
                        You don't have permission to access this feature. Request temporary access from an admin.
                    </DialogContentText>
                    <DialogContentText sx={{ mb: 2, fontWeight: 'bold' }}>
                        Required permission: {permission?.replace(/[-_]/g, ' ')}
                    </DialogContentText>
                    <TextField
                        label="Duration (minutes)"
                        type="number"
                        value={durationMinutes}
                        onChange={(e) => setDurationMinutes(parseInt(e.target.value) || 60)}
                        fullWidth
                        sx={{ mb: 2 }}
                        inputProps={{ min: 5, max: 1440 }}
                    />
                    <TextField
                        label="Reason (optional)"
                        multiline
                        rows={2}
                        value={reason}
                        onChange={(e) => setReason(e.target.value)}
                        fullWidth
                    />
                </DialogContent>
                <DialogActions>
                    <Button onClick={onClose}>Cancel</Button>
                    <Button onClick={handleSubmit} variant="contained">
                        Submit Request
                    </Button>
                </DialogActions>
            </Dialog>

            <Snackbar
                open={snackbar.open}
                autoHideDuration={4000}
                onClose={() => setSnackbar((s) => ({ ...s, open: false }))}
                anchorOrigin={{ vertical: 'bottom', horizontal: 'right' }}
            >
                <Alert severity={snackbar.severity} variant="filled" onClose={() => setSnackbar((s) => ({ ...s, open: false }))}>
                    {snackbar.message}
                </Alert>
            </Snackbar>
        </>
    );
}
