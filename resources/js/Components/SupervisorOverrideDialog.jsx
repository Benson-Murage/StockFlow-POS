import React, { useState, useEffect } from 'react';
import { Dialog, DialogTitle, DialogContent, DialogContentText, DialogActions, Button, TextField, Box, Snackbar, Alert, FormControlLabel, Checkbox } from '@mui/material';
import PersonIcon from '@mui/icons-material/Person';
import VpnKeyIcon from '@mui/icons-material/VpnKey';

export default function SupervisorOverrideDialog({ open, onClose, permission, onSubmit }) {
    const [adminIdentifier, setAdminIdentifier] = useState('');
    const [password, setPassword] = useState('');
    const [code, setCode] = useState('');
    const [durationMinutes, setDurationMinutes] = useState(1);
    const [singleUse, setSingleUse] = useState(true);
    const [requirePassword, setRequirePassword] = useState(false);
    const [loading, setLoading] = useState(false);
    const [snackbar, setSnackbar] = useState({ open: false, message: '', severity: 'success' });

    useEffect(() => {
        if (open) {
            setAdminIdentifier('');
            setPassword('');
            setCode('');
            setDurationMinutes(1);
            setSingleUse(true);
            setRequirePassword(false);
        }
    }, [open]);

    const handleSubmit = async () => {
        if (!adminIdentifier || !code) {
            setSnackbar({ open: true, message: 'Please fill in all required fields', severity: 'error' });
            return;
        }

        setLoading(true);
        try {
            const response = await fetch('/api/supervisor/authorize', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({
                    permission_name: permission,
                    code: code,
                    duration_minutes: singleUse ? 1 : durationMinutes,
                    admin_identifier: adminIdentifier,
                    password: requirePassword ? password : undefined,
                    action: singleUse ? 'single_action' : undefined,
                }),
            });

            const data = await response.json();

            if (data.success) {
                setSnackbar({ open: true, message: data.message, severity: 'success' });
                setAdminIdentifier('');
                setPassword('');
                setCode('');
                setDurationMinutes(1);
                setSingleUse(true);
                onClose();
                if (onSubmit) onSubmit(data);
            } else {
                setSnackbar({ open: true, message: data.message, severity: 'error' });
            }
        } catch (error) {
            setSnackbar({ open: true, message: 'Authorization failed. Please try again.', severity: 'error' });
        } finally {
            setLoading(false);
        }
    };

    return (
        <>
            <Dialog open={open} onClose={onClose} maxWidth="xs" fullWidth>
                <DialogTitle>Supervisor Override</DialogTitle>
                <DialogContent>
                    <DialogContentText sx={{ mb: 2 }}>
                        A supervisor must authorize this action. Enter the supervisor's 2FA code.
                    </DialogContentText>
                    <DialogContentText sx={{ mb: 2, fontWeight: 'bold' }}>
                        Required permission: {permission?.replace(/[-_]/g, ' ')}
                    </DialogContentText>
                    <Box sx={{ display: 'flex', flexDirection: 'column', gap: 2 }}>
                        <TextField
                            label="Supervisor Email or Username"
                            value={adminIdentifier}
                            onChange={(e) => setAdminIdentifier(e.target.value)}
                            fullWidth
                            required
                            autoFocus
                            InputProps={{
                                startAdornment: <PersonIcon sx={{ mr: 1, color: 'text.secondary' }} />,
                            }}
                        />
                        <TextField
                            label="6-Digit 2FA Code"
                            value={code}
                            onChange={(e) => setCode(e.target.value.replace(/\D/g, '').slice(0, 6))}
                            fullWidth
                            required
                            inputProps={{ maxLength: 6, style: { textAlign: 'center', fontSize: '1.5rem', letterSpacing: '0.5rem' } }}
                            InputProps={{
                                startAdornment: <VpnKeyIcon sx={{ mr: 1, color: 'text.secondary' }} />,
                            }}
                        />
                        <FormControlLabel
                            control={
                                <Checkbox
                                    checked={singleUse}
                                    onChange={(e) => setSingleUse(e.target.checked)}
                                    color="primary"
                                />
                            }
                            label="Single use only (recommended for refunds)"
                        />
                        {!singleUse && (
                            <TextField
                                label="Duration (minutes)"
                                type="number"
                                value={durationMinutes}
                                onChange={(e) => setDurationMinutes(Math.max(1, parseInt(e.target.value) || 1))}
                                fullWidth
                                inputProps={{ min: 1, max: 60 }}
                                helperText="Access will be revoked automatically after this time"
                            />
                        )}
                        {requirePassword && (
                            <TextField
                                label="Supervisor Password"
                                type="password"
                                value={password}
                                onChange={(e) => setPassword(e.target.value)}
                                fullWidth
                                required
                                InputProps={{
                                    startAdornment: <VpnKeyIcon sx={{ mr: 1, color: 'text.secondary' }} />,
                                }}
                            />
                        )}
                    </Box>
                </DialogContent>
                <DialogActions>
                    <Button onClick={onClose} disabled={loading}>Cancel</Button>
                    <Button onClick={handleSubmit} variant="contained" disabled={loading || !adminIdentifier || code.length !== 6 || (requirePassword && !password)}>
                        {loading ? 'Verifying...' : 'Authorize'}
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
