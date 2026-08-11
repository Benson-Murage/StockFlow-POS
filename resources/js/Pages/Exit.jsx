import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout";
import { Head, router } from "@inertiajs/react";
import { Box, Typography, Paper, Button, CircularProgress, Alert } from "@mui/material";
import { useState, useEffect } from "react";
import BackupIcon from "@mui/icons-material/Backup";
import PowerSettingsNewIcon from "@mui/icons-material/PowerSettingsNew";
import ArrowBackIcon from "@mui/icons-material/ArrowBack";
import Swal from "sweetalert2";
import axios from "axios";
import { invoke } from '@tauri-apps/api/core';

export default function Exit() {
    const [backingUp, setBackingUp] = useState(false);
    const [backupStatus, setBackupStatus] = useState(null);
    const [closing, setClosing] = useState(false);
    const [isTauri, setIsTauri] = useState(false);

    useEffect(() => {
        setIsTauri(typeof window !== 'undefined' && window.__TAURI__);
    }, []);

    const handleBackupAndClose = async () => {
        setBackingUp(true);
        setBackupStatus(null);
        try {
            const response = await axios.post('/exit/backup-and-close');
            setBackupStatus({ type: 'success', message: response.data.message || 'Backup completed. Closing application...' });
            setClosing(true);
            setTimeout(() => {
                if (isTauri) {
                    invoke('close_app');
                } else {
                    window.close();
                }
            }, 2000);
        } catch (error) {
            setBackupStatus({ type: 'error', message: error.response?.data?.message || 'Backup failed. Please try again.' });
            setBackingUp(false);
        }
    };

    const handleCloseOnly = async () => {
        try {
            await axios.post('/logout');
        } catch (e) {
            // ignore logout errors
        }
        if (isTauri) {
            invoke('close_app');
        } else {
            window.close();
        }
    };

    const handleBack = () => {
        router.visit('/dashboard');
    };

    return (
        <AuthenticatedLayout>
            <Head title="Exit StockFlowPOS" />
            <Box sx={{ maxWidth: 600, mx: 'auto', mt: 8, display: 'flex', flexDirection: 'column', alignItems: 'center' }}>
                <Typography variant="h4" fontWeight="bold" gutterBottom>
                    Exit StockFlowPOS
                </Typography>
                <Typography variant="body1" color="text.secondary" sx={{ mb: 4, textAlign: 'center' }}>
                    Choose an option below before exiting. Your data will be safely backed up.
                </Typography>

                <Paper sx={{ p: 4, width: '100%', maxWidth: 500 }}>
                    {backupStatus && (
                        <Alert severity={backupStatus.type} sx={{ mb: 3 }}>
                            {backupStatus.message}
                        </Alert>
                    )}

                    <Box sx={{ display: 'flex', flexDirection: 'column', gap: 2 }}>
                        <Button
                            variant="contained"
                            size="large"
                            startIcon={backingUp ? <CircularProgress size={24} color="inherit" /> : <BackupIcon />}
                            onClick={handleBackupAndClose}
                            disabled={backingUp || closing}
                            sx={{ py: 2, fontSize: '1.1rem' }}
                        >
                            {backingUp ? 'Backing up data...' : closing ? 'Closing...' : 'Backup and Exit'}
                        </Button>

                        <Button
                            variant="outlined"
                            size="large"
                            startIcon={<PowerSettingsNewIcon />}
                            onClick={handleCloseOnly}
                            disabled={backingUp || closing}
                            sx={{ py: 2, fontSize: '1.1rem' }}
                        >
                            Exit Without Backup
                        </Button>

                        <Button
                            variant="text"
                            startIcon={<ArrowBackIcon />}
                            onClick={handleBack}
                            disabled={backingUp || closing}
                            sx={{ py: 1 }}
                        >
                            Back to Dashboard
                        </Button>
                    </Box>
                </Paper>
            </Box>
        </AuthenticatedLayout>
    );
}
