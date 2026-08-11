import React, { useState } from 'react';
import { Head } from '@inertiajs/react';
import { Box, Button, Typography, Paper, Snackbar, Alert } from '@mui/material';
import LockIcon from '@mui/icons-material/Lock';
import RequestIcon from '@mui/icons-material/AssignmentReturn';
import SupervisorIcon from '@mui/icons-material/VerifiedUser';
import PermissionRequestDialog from '@/Components/PermissionRequests/PermissionRequestDialog';
import SupervisorOverrideDialog from '@/Components/SupervisorOverrideDialog';

export default function Forbidden({ permission, availablePermissions }) {
    const [requestOpen, setRequestOpen] = useState(false);
    const [supervisorOpen, setSupervisorOpen] = useState(false);
    const [snackbar, setSnackbar] = useState({ open: false, message: '', severity: 'success' });

    const handleRequestSubmit = (data) => {
        fetch('/permission-requests', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify(data),
        })
            .then((response) => {
                if (!response.ok) throw new Error('Failed to submit request');
                setSnackbar({ open: true, message: 'Permission request submitted successfully', severity: 'success' });
                setRequestOpen(false);
            })
            .catch(() => {
                setSnackbar({ open: true, message: 'Failed to submit request', severity: 'error' });
            });
    };

    const handleSupervisorSuccess = (data) => {
        setSnackbar({ open: true, message: data.message || 'Supervisor override granted', severity: 'success' });
        setTimeout(() => {
            window.location.reload();
        }, 1500);
    };

    return (
        <>
            <Head title="Access Denied" />
            <Box
                sx={{
                    minHeight: '100vh',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    bgcolor: '#f3f4f6',
                    p: 3,
                }}
            >
                <Paper sx={{ p: 5, maxWidth: 500, textAlign: 'center' }}>
                    <LockIcon sx={{ fontSize: 80, color: 'error.main', mb: 2 }} />
                    <Typography variant="h4" fontWeight="bold" gutterBottom>
                        Access Denied
                    </Typography>
                    <Typography variant="body1" color="text.secondary" sx={{ mb: 1 }}>
                        You don't have permission to access this feature.
                    </Typography>
                    {permission && (
                        <Typography variant="body2" color="text.secondary" sx={{ mb: 3 }}>
                            Required permission: <strong>{permission.replace(/[-_]/g, ' ')}</strong>
                        </Typography>
                    )}
                    <Box sx={{ display: 'flex', flexDirection: 'column', gap: 2, alignItems: 'center' }}>
                        <Button
                            variant="contained"
                            size="large"
                            startIcon={<SupervisorIcon />}
                            onClick={() => setSupervisorOpen(true)}
                            sx={{ minWidth: 200 }}
                        >
                            Supervisor Override
                        </Button>
                        <Button
                            variant="outlined"
                            size="large"
                            startIcon={<RequestIcon />}
                            onClick={() => setRequestOpen(true)}
                            sx={{ minWidth: 200 }}
                        >
                            Request Permission
                        </Button>
                    </Box>
                    <br />
                    <Button variant="text" onClick={() => window.history.back()}>
                        Go Back
                    </Button>
                </Paper>
            </Box>

            <PermissionRequestDialog
                open={requestOpen}
                onClose={() => setRequestOpen(false)}
                permission={permission}
                availablePermissions={availablePermissions}
                onSubmit={handleRequestSubmit}
            />

            <SupervisorOverrideDialog
                open={supervisorOpen}
                onClose={() => setSupervisorOpen(false)}
                permission={permission}
                onSubmit={handleSupervisorSuccess}
            />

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
