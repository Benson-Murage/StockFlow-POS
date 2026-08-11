import * as React from 'react';
import { useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import {
    Box,
    Button,
    TextField,
    IconButton,
    Chip,
    Typography,
    Paper,
    Table,
    TableBody,
    TableCell,
    TableContainer,
    TableHead,
    TableRow,
    Dialog,
    DialogTitle,
    DialogContent,
    DialogContentText,
    DialogActions,
    Select,
    MenuItem,
    FormControl,
    InputLabel,
    Snackbar,
    Alert,
    Tooltip,
} from '@mui/material';
import AddIcon from '@mui/icons-material/Add';
import CheckIcon from '@mui/icons-material/Check';
import CancelIcon from '@mui/icons-material/Cancel';
import HourglassEmptyIcon from '@mui/icons-material/HourglassEmpty';
import RevokeIcon from '@mui/icons-material/Block';
import dayjs from 'dayjs';

export default function PermissionRequests({ requests, availablePermissions, isAdmin }) {
    const [requestOpen, setRequestOpen] = useState(false);
    const [approveOpen, setApproveOpen] = useState(false);
    const [rejectOpen, setRejectOpen] = useState(false);
    const [selectedRequest, setSelectedRequest] = useState(null);
    const [adminNote, setAdminNote] = useState('');
    const [durationMinutes, setDurationMinutes] = useState(60);
    const [formData, setFormData] = useState({ permission_name: '', reason: '', duration_minutes: 60 });
    const [snackbar, setSnackbar] = useState({ open: false, message: '', severity: 'success' });

    const showMessage = (message, severity = 'success') => {
        setSnackbar({ open: true, message, severity });
    };

    const submitRequest = (e) => {
        e.preventDefault();
        router.post('/permission-requests', formData, {
            onSuccess: () => {
                setRequestOpen(false);
                setFormData({ permission_name: '', reason: '', duration_minutes: 60 });
                showMessage('Permission request submitted successfully');
            },
            onError: (errors) => {
                showMessage(errors.permission_name || 'Failed to submit request', 'error');
            },
        });
    };

    const approveRequest = () => {
        if (!selectedRequest) return;
        router.post(`/permission-requests/${selectedRequest.id}/approve`, {
            admin_note: adminNote,
            duration_minutes: durationMinutes,
        }, {
            onSuccess: () => {
                setApproveOpen(false);
                setSelectedRequest(null);
                setAdminNote('');
                setDurationMinutes(60);
                showMessage('Permission request approved');
            },
        });
    };

    const rejectRequest = () => {
        if (!selectedRequest) return;
        router.post(`/permission-requests/${selectedRequest.id}/reject`, {
            admin_note: adminNote,
        }, {
            onSuccess: () => {
                setRejectOpen(false);
                setSelectedRequest(null);
                setAdminNote('');
                showMessage('Permission request rejected');
            },
        });
    };

    const revokeRequest = (request) => {
        if (!confirm('Are you sure you want to revoke this permission?')) return;
        router.post(`/permission-requests/${request.id}/revoke`, {}, {
            onSuccess: () => showMessage('Permission revoked successfully'),
        });
    };

    const getStatusChip = (request) => {
        const statusConfig = {
            pending: { label: 'Pending', color: 'warning' },
            approved: { label: request.is_active ? 'Active' : 'Expired', color: request.is_active ? 'success' : 'default' },
            rejected: { label: 'Rejected', color: 'error' },
        };
        const config = statusConfig[request.status] || { label: request.status, color: 'default' };
        return <Chip label={config.label} color={config.color} size="small" />;
    };

    return (
        <AuthenticatedLayout
            header={<h2 className="font-semibold text-xl text-gray-800 leading-tight">Permission Requests</h2>}
        >
            <Head title="Permission Requests" />

            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
                    <Box display="flex" justifyContent="space-between" alignItems="center" mb={3}>
                        <Typography variant="h5" fontWeight="bold">
                            {isAdmin ? 'All Permission Requests' : 'My Permission Requests'}
                        </Typography>
                        {!isAdmin && (
                            <Button
                                variant="contained"
                                startIcon={<AddIcon />}
                                onClick={() => setRequestOpen(true)}
                            >
                                Request Permission
                            </Button>
                        )}
                    </Box>

                    <Paper sx={{ width: '100%', overflow: 'hidden' }}>
                        <TableContainer>
                            <Table>
                                <TableHead>
                                    <TableRow>
                                        <TableCell>User</TableCell>
                                        <TableCell>Permission</TableCell>
                                        <TableCell>Reason</TableCell>
                                        <TableCell>Status</TableCell>
                                        <TableCell>Expires</TableCell>
                                        <TableCell>Actions</TableCell>
                                    </TableRow>
                                </TableHead>
                                <TableBody>
                                    {requests.data.length === 0 && (
                                        <TableRow>
                                            <TableCell colSpan={6} align="center" sx={{ py: 8 }}>
                                                <HourglassEmptyIcon sx={{ fontSize: 60, color: 'text.disabled', mb: 2 }} />
                                                <Typography variant="h6" color="text.secondary">
                                                    No permission requests yet
                                                </Typography>
                                                <Typography variant="body2" color="text.secondary">
                                                    {isAdmin
                                                        ? 'Permission requests from cashiers will appear here.'
                                                        : 'Request access to restricted features when needed.'}
                                                </Typography>
                                            </TableCell>
                                        </TableRow>
                                    )}
                                    {requests.data.map((request) => (
                                        <TableRow key={request.id} hover>
                                            <TableCell>
                                                {isAdmin ? request.user?.name : 'You'}
                                            </TableCell>
                                            <TableCell>
                                                <Chip
                                                    label={request.permission_name.replace(/[-_]/g, ' ')}
                                                    variant="outlined"
                                                    size="small"
                                                />
                                            </TableCell>
                                            <TableCell>
                                                <Typography variant="body2" sx={{ maxWidth: 300 }}>
                                                    {request.reason || '-'}
                                                </Typography>
                                            </TableCell>
                                            <TableCell>{getStatusChip(request)}</TableCell>
                                            <TableCell>
                                                {request.expires_at
                                                    ? dayjs(request.expires_at).format('YYYY-MM-DD HH:mm')
                                                    : request.status === 'approved'
                                                        ? 'Permanent'
                                                        : '-'}
                                            </TableCell>
                                            <TableCell>
                                                {isAdmin && request.status === 'pending' && (
                                                    <Box display="flex" gap={1}>
                                                        <Tooltip title="Approve">
                                                            <IconButton
                                                                color="success"
                                                                onClick={() => {
                                                                    setSelectedRequest(request);
                                                                    setApproveOpen(true);
                                                                }}
                                                            >
                                                                <CheckIcon />
                                                            </IconButton>
                                                        </Tooltip>
                                                        <Tooltip title="Reject">
                                                            <IconButton
                                                                color="error"
                                                                onClick={() => {
                                                                    setSelectedRequest(request);
                                                                    setRejectOpen(true);
                                                                }}
                                                            >
                                                                <CancelIcon />
                                                            </IconButton>
                                                        </Tooltip>
                                                    </Box>
                                                )}
                                                {isAdmin && request.status === 'approved' && request.is_active && (
                                                    <Tooltip title="Revoke">
                                                        <IconButton
                                                            color="error"
                                                            onClick={() => revokeRequest(request)}
                                                        >
                                                            <RevokeIcon />
                                                        </IconButton>
                                                    </Tooltip>
                                                )}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </TableContainer>
                    </Paper>
                </div>
            </div>

            {/* Request Dialog */}
            <Dialog open={requestOpen} onClose={() => setRequestOpen(false)} maxWidth="sm" fullWidth>
                <DialogTitle>Request Permission</DialogTitle>
                <form onSubmit={submitRequest}>
                    <DialogContent>
                        <DialogContentText sx={{ mb: 2 }}>
                            Request temporary access to a restricted feature. An admin will review your request.
                        </DialogContentText>
                        <FormControl fullWidth sx={{ mb: 2 }}>
                            <InputLabel>Permission</InputLabel>
                            <Select
                                value={formData.permission_name}
                                label="Permission"
                                onChange={(e) => setFormData({ ...formData, permission_name: e.target.value })}
                                required
                            >
                                {availablePermissions.map((perm) => (
                                    <MenuItem key={perm.name} value={perm.name}>
                                        {perm.label}
                                    </MenuItem>
                                ))}
                            </Select>
                        </FormControl>
                        <TextField
                            label="Duration (minutes)"
                            type="number"
                            value={formData.duration_minutes}
                            onChange={(e) => setFormData({ ...formData, duration_minutes: parseInt(e.target.value) || 60 })}
                            fullWidth
                            sx={{ mb: 2 }}
                            inputProps={{ min: 5, max: 1440 }}
                        />
                        <TextField
                            label="Reason"
                            multiline
                            rows={3}
                            value={formData.reason}
                            onChange={(e) => setFormData({ ...formData, reason: e.target.value })}
                            fullWidth
                            placeholder="Explain why you need this permission..."
                        />
                    </DialogContent>
                    <DialogActions>
                        <Button onClick={() => setRequestOpen(false)}>Cancel</Button>
                        <Button type="submit" variant="contained" disabled={!formData.permission_name}>
                            Submit Request
                        </Button>
                    </DialogActions>
                </form>
            </Dialog>

            {/* Approve Dialog */}
            <Dialog open={approveOpen} onClose={() => setApproveOpen(false)} maxWidth="xs" fullWidth>
                <DialogTitle>Approve Permission Request</DialogTitle>
                <DialogContent>
                    <DialogContentText sx={{ mb: 2 }}>
                        Approve permission for: <strong>{selectedRequest?.permission_name}</strong>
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
                        label="Admin Note (optional)"
                        multiline
                        rows={2}
                        value={adminNote}
                        onChange={(e) => setAdminNote(e.target.value)}
                        fullWidth
                    />
                </DialogContent>
                <DialogActions>
                    <Button onClick={() => setApproveOpen(false)}>Cancel</Button>
                    <Button onClick={approveRequest} variant="contained" color="success">
                        Approve
                    </Button>
                </DialogActions>
            </Dialog>

            {/* Reject Dialog */}
            <Dialog open={rejectOpen} onClose={() => setRejectOpen(false)} maxWidth="xs" fullWidth>
                <DialogTitle>Reject Permission Request</DialogTitle>
                <DialogContent>
                    <DialogContentText sx={{ mb: 2 }}>
                        Reject permission for: <strong>{selectedRequest?.permission_name}</strong>
                    </DialogContentText>
                    <TextField
                        label="Reason for rejection (optional)"
                        multiline
                        rows={2}
                        value={adminNote}
                        onChange={(e) => setAdminNote(e.target.value)}
                        fullWidth
                    />
                </DialogContent>
                <DialogActions>
                    <Button onClick={() => setRejectOpen(false)}>Cancel</Button>
                    <Button onClick={rejectRequest} variant="contained" color="error">
                        Reject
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
