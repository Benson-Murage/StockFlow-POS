import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import UpdatePasswordForm from './Partials/UpdatePasswordForm';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm';
import { Head, usePage } from '@inertiajs/react';
import { useState, useEffect } from 'react';
import axios from 'axios';
import Swal from 'sweetalert2';
import {
    Box,
    Button,
    CircularProgress,
    Typography,
    Alert,
    Snackbar,
    TextField,
    Grid,
    Paper,
    Dialog,
    DialogTitle,
    DialogContent,
    DialogContentText,
    DialogActions,
    Switch,
    FormControlLabel,
} from '@mui/material';
import SecurityIcon from '@mui/icons-material/Security';
import QrCodeIcon from '@mui/icons-material/QrCode2';
import KeyIcon from '@mui/icons-material/Key';

export default function Edit({ mustVerifyEmail, status, supervisorSettings }) {
    const auth = usePage().props.auth.user;
    const [twoFactorEnabled, setTwoFactorEnabled] = useState(!!auth.two_factor_confirmed_at);
    const [twoFactorSecret, setTwoFactorSecret] = useState('');
    const [qrCodeUrl, setQrCodeUrl] = useState('');
    const [recoveryCodes, setRecoveryCodes] = useState('');
    const [loading, setLoading] = useState(false);
    const [setupOpen, setSetupOpen] = useState(false);
    const [confirmCode, setConfirmCode] = useState('');
    const [confirmLoading, setConfirmLoading] = useState(false);
    const [disableCode, setDisableCode] = useState('');
    const [disableOpen, setDisableOpen] = useState(false);
    const [disableLoading, setDisableLoading] = useState(false);
    const [snackbar, setSnackbar] = useState({ open: false, message: '', severity: 'success' });
    const [supervisorDuration, setSupervisorDuration] = useState(supervisorSettings?.default_duration ?? 5);
    const [requirePassword, setRequirePassword] = useState(supervisorSettings?.require_password ?? false);
    const [savingSettings, setSavingSettings] = useState(false);

    const showMessage = (message, severity = 'success') => {
        setSnackbar({ open: true, message, severity });
    };

    const saveSupervisorSettings = async () => {
        setSavingSettings(true);
        try {
            await axios.post('/profile/supervisor-settings', {
                default_duration: supervisorDuration,
                require_password: requirePassword,
            });
            showMessage('Supervisor settings updated');
        } catch (e) {
            showMessage(e.response?.data?.message || 'Failed to update settings', 'error');
        } finally {
            setSavingSettings(false);
        }
    };

    const startSetup = async () => {
        setLoading(true);
        setTwoFactorSecret('');
        setQrCodeUrl('');
        setRecoveryCodes('');
        setConfirmCode('');
        try {
            const res = await axios.post('/user/two-factor/enable', {
                secret: '',
                recovery_codes: '',
            });
            const data = res.data;
            const secret = data.secret || '';
            setTwoFactorSecret(secret);
            setQrCodeUrl(data.qr_code_url || '');
            setRecoveryCodes(data.recovery_codes || '');
            setSetupOpen(true);
        } catch (e) {
            showMessage(e.response?.data?.message || 'Failed to start 2FA setup', 'error');
        } finally {
            setLoading(false);
        }
    };

    const confirmSetup = async () => {
        if (!confirmCode || confirmCode.length !== 6) {
            showMessage('Enter the 6-digit code from your authenticator app', 'error');
            return;
        }
        setConfirmLoading(true);
        try {
            await axios.post('/user/two-factor/confirm', { code: confirmCode });
            setTwoFactorEnabled(true);
            setSetupOpen(false);
            setConfirmCode('');
            showMessage('Two-factor authentication enabled.');
        } catch (e) {
            showMessage(e.response?.data?.message || 'Invalid code', 'error');
        } finally {
            setConfirmLoading(false);
        }
    };

    const requestDisable = () => {
        setDisableCode('');
        setDisableOpen(true);
    };

    const disableTwoFactor = async () => {
        setDisableLoading(true);
        try {
            await axios.post('/user/two-factor/disable', { code: disableCode });
            setTwoFactorEnabled(false);
            setDisableOpen(false);
            setDisableCode('');
            showMessage('Two-factor authentication disabled.');
        } catch (e) {
            showMessage(e.response?.data?.message || 'Invalid code', 'error');
        } finally {
            setDisableLoading(false);
        }
    };

    return (
        <AuthenticatedLayout
            header={<h2 className="font-semibold text-xl text-gray-800 leading-tight">Profile</h2>}
        >
            <Head title="Profile" />

            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                    <div className="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                        <UpdateProfileInformationForm
                            mustVerifyEmail={mustVerifyEmail}
                            status={status}
                            className="max-w-xl"
                        />
                    </div>

                    <div className="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                        <UpdatePasswordForm className="max-w-xl" />
                    </div>

                    <div className="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                        <Box sx={{ display: 'flex', alignItems: 'center', gap: 2, mb: 2 }}>
                            <SecurityIcon color={twoFactorEnabled ? 'success' : 'disabled'} />
                            <Typography variant="h6">Two-Factor Authentication</Typography>
                        </Box>
                        <Typography variant="body2" color="text.secondary" sx={{ mb: 2 }}>
                            Add an extra layer of security to your account. After enabling, you will need to enter a code from your authenticator app when logging in.
                        </Typography>

                        {twoFactorEnabled ? (
                            <Box>
                                <Alert severity="success" sx={{ mb: 2 }}>
                                    Two-factor authentication is enabled for this account.
                                </Alert>
                                <Button variant="outlined" color="error" onClick={requestDisable}>
                                    Disable 2FA
                                </Button>
                            </Box>
                        ) : (
                            <Box>
                                <Button
                                    variant="contained"
                                    onClick={startSetup}
                                    disabled={loading || auth.user_role !== 'super-admin'}
                                    startIcon={loading ? <CircularProgress size={18} /> : <QrCodeIcon />}
                                >
                                    {auth.user_role === 'super-admin' ? 'Enable 2FA' : 'Only super-admin can enable 2FA'}
                                </Button>
                            </Box>
                        )}
                    </div>

                    {twoFactorEnabled && (
                        <Box sx={{ mt: 2 }}>
                            <Button
                                variant="outlined"
                                color="warning"
                                onClick={async () => {
                                    if (!confirm('This will log you out on all devices. Continue?')) return;
                                    const password = prompt('Enter your password to confirm:');
                                    if (!password) return;
                                    try {
                                        await axios.post('/profile/revoke-sessions', { password });
                                        showMessage('All sessions revoked. You will be logged out.', 'success');
                                        setTimeout(() => window.location.href = '/login', 1500);
                                    } catch (e) {
                                        showMessage(e.response?.data?.message || 'Failed to revoke sessions', 'error');
                                    }
                                }}
                            >
                                Revoke All Sessions
                            </Button>
                        </Box>
                    )}

                    {auth.user_role === 'super-admin' && (
                        <Box sx={{ mt: 4, pt: 3, borderTop: '1px solid #e5e7eb' }}>
                            <Typography variant="h6" sx={{ mb: 2 }}>
                                Supervisor Override Settings
                            </Typography>
                            <Typography variant="body2" color="text.secondary" sx={{ mb: 2 }}>
                                Configure how supervisors authorize cashiers for restricted actions.
                            </Typography>
                            <Grid container spacing={3}>
                                <Grid size={{ xs: 12, sm: 6 }}>
                                    <TextField
                                        label="Default Duration (minutes)"
                                        type="number"
                                        value={supervisorDuration}
                                        onChange={(e) => setSupervisorDuration(parseInt(e.target.value) || 5)}
                                        fullWidth
                                        inputProps={{ min: 5, max: 60 }}
                                        helperText="How long the override lasts if not specified"
                                    />
                                </Grid>
                                <Grid size={{ xs: 12, sm: 6 }}>
                                    <FormControlLabel
                                        control={
                                            <Switch
                                                checked={requirePassword}
                                                onChange={(e) => setRequirePassword(e.target.checked)}
                                            />
                                        }
                                        label="Require password in addition to 2FA"
                                    />
                                    <Typography variant="caption" color="text.secondary">
                                        When enabled, supervisors must enter both password and 2FA code
                                    </Typography>
                                </Grid>
                            </Grid>
                            <Button
                                variant="contained"
                                onClick={saveSupervisorSettings}
                                disabled={savingSettings}
                                sx={{ mt: 2 }}
                            >
                                {savingSettings ? 'Saving...' : 'Save Supervisor Settings'}
                            </Button>
                        </Box>
                    )}
                </div>
            </div>

            <Dialog open={setupOpen} onClose={() => setSetupOpen(false)} maxWidth="sm" fullWidth>
                <DialogTitle>Set up two-factor authentication</DialogTitle>
                <DialogContent>
                    <DialogContentText sx={{ mb: 2 }}>
                        Scan this QR code with your authenticator app, then enter the 6-digit code to confirm setup.
                    </DialogContentText>
                    {qrCodeUrl && (
                            <Box sx={{ textAlign: 'center', mb: 2 }}>
                                <img src={qrCodeUrl} alt="2FA QR Code" style={{ maxWidth: '100%', height: 'auto' }} />
                            </Box>
                        )}
                        {twoFactorSecret && (
                            <Paper variant="outlined" sx={{ p: 1.5, mb: 2, wordBreak: 'break-all' }}>
                                <Typography variant="caption" color="text.secondary">Secret key</Typography>
                                <Typography variant="body2">{twoFactorSecret}</Typography>
                            </Paper>
                        )}
                        {recoveryCodes && (
                            <Paper variant="outlined" sx={{ p: 1.5, mb: 2, whiteSpace: 'pre-wrap' }}>
                                <Typography variant="caption" color="text.secondary">Recovery codes</Typography>
                                <Typography variant="body2">{recoveryCodes}</Typography>
                            </Paper>
                        )}
                        <TextField
                            label="Confirm code"
                            value={confirmCode}
                            onChange={(e) => setConfirmCode(e.target.value.replace(/\D/g, '').slice(0, 6))}
                            inputProps={{ maxLength: 6 }}
                            fullWidth
                            size="small"
                        />
                </DialogContent>
                <DialogActions>
                    <Button onClick={() => setSetupOpen(false)} disabled={confirmLoading}>Cancel</Button>
                    <Button onClick={confirmSetup} variant="contained" disabled={confirmLoading || confirmCode.length !== 6}>
                        {confirmLoading ? 'Confirming...' : 'Confirm'}
                    </Button>
                </DialogActions>
            </Dialog>

            <Dialog open={disableOpen} onClose={() => setDisableOpen(false)} maxWidth="xs" fullWidth>
                <DialogTitle>Disable two-factor authentication</DialogTitle>
                <DialogContent>
                    <DialogContentText sx={{ mb: 2 }}>
                        Enter the 6-digit code from your authenticator app to disable 2FA.
                    </DialogContentText>
                    <TextField
                        label="Code"
                        value={disableCode}
                        onChange={(e) => setDisableCode(e.target.value.replace(/\D/g, '').slice(0, 6))}
                        inputProps={{ maxLength: 6 }}
                        fullWidth
                        size="small"
                    />
                </DialogContent>
                <DialogActions>
                    <Button onClick={() => setDisableOpen(false)} disabled={disableLoading}>Cancel</Button>
                    <Button onClick={disableTwoFactor} variant="contained" color="error" disabled={disableLoading || disableCode.length !== 6}>
                        {disableLoading ? 'Disabling...' : 'Disable'}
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
        </AuthenticatedLayout>
    );
}
