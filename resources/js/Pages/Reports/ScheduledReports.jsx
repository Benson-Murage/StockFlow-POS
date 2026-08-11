import * as React from "react";
import { useState, useEffect } from "react";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout";
import { Head, router } from "@inertiajs/react";
import Grid from "@mui/material/Grid";
import {
    Button,
    TextField,
    IconButton,
    Chip,
    Typography,
    Paper,
    Box,
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableRow,
    Switch,
    FormControlLabel,
    Select,
    MenuItem,
    InputLabel,
    FormControl,
    Snackbar,
    Alert,
    Dialog,
    DialogTitle,
    DialogContent,
    DialogActions,
} from "@mui/material";
import AddCircleIcon from '@mui/icons-material/AddCircle';
import DeleteIcon from '@mui/icons-material/Delete';
import PlayArrowIcon from '@mui/icons-material/PlayArrow';
import PauseIcon from '@mui/icons-material/Pause';
import RefreshIcon from '@mui/icons-material/Refresh';
import dayjs from "dayjs";
import Swal from "sweetalert2";
import axios from "axios";

export default function ScheduledReports({ scheduledReports }) {
    const [reports, setReports] = useState(scheduledReports || []);
    const [dialogOpen, setDialogOpen] = useState(false);
    const [editingId, setEditingId] = useState(null);
    const [formData, setFormData] = useState({
        name: '',
        report_type: 'sales',
        frequency: 'daily',
        time_of_day: '08:00',
        day_of_week: '1',
        day_of_month: '1',
        recipients: '',
        export_formats: '["csv"]',
        is_active: true,
    });
    const [snackbar, setSnackbar] = useState({ open: false, message: '', severity: 'success' });
    const [loading, setLoading] = useState(false);

    const frequencies = [
        { value: 'daily', label: 'Daily' },
        { value: 'weekly', label: 'Weekly' },
        { value: 'monthly', label: 'Monthly' },
    ];

    const reportTypes = [
        { value: 'sales', label: 'Sales' },
        { value: 'profit_loss', label: 'Profit & Loss' },
        { value: 'inventory', label: 'Inventory' },
        { value: 'daily_cash', label: 'Daily Cash' },
        { value: 'product_velocity', label: 'Product Velocity' },
        { value: 'branch_performance', label: 'Branch Performance' },
        { value: 'cashier_performance', label: 'Cashier Performance' },
        { value: 'purchase_analytics', label: 'Purchase Analytics' },
        { value: 'expense_analytics', label: 'Expense Analytics' },
    ];

    const loadReports = () => {
        setLoading(true);
        axios.get('/api/scheduled-reports')
            .then((response) => {
                setReports(response.data.data || []);
            })
            .catch(() => {})
            .finally(() => setLoading(false));
    };

    useEffect(() => {
        loadReports();
    }, []);

    const handleSubmit = async (e) => {
        e.preventDefault();
        if (!formData.name || !formData.report_type) {
            Swal.fire('Error', 'Name and report type are required', 'error');
            return;
        }

        setLoading(true);
        let payload;
        try {
            payload = {
                ...formData,
                recipients: formData.recipients ? formData.recipients.split(',').map(r => r.trim()) : [],
                export_formats: JSON.parse(formData.export_formats || '["csv"]'),
            };
        } catch (parseError) {
            setLoading(false);
            Swal.fire('Error', 'Export formats must be valid JSON (e.g., ["csv"])', 'error');
            return;
        }

        try {
            if (editingId) {
                await axios.put(`/api/scheduled-reports/${editingId}`, payload);
                Swal.fire('Success!', 'Report updated successfully', 'success');
            } else {
                await axios.post('/api/scheduled-reports', payload);
                Swal.fire('Success!', 'Report scheduled successfully', 'success');
            }
            setDialogOpen(false);
            setEditingId(null);
            resetForm();
            loadReports();
        } catch (error) {
            const message = error.response?.data?.message || 'Failed to save scheduled report';
            Swal.fire('Error', message, 'error');
        } finally {
            setLoading(false);
        }
    };

    const handleEdit = (report) => {
        setEditingId(report.id);
        setFormData({
            name: report.name,
            report_type: report.report_type,
            frequency: report.frequency,
            time_of_day: report.time_of_day?.substring(0, 5) || '08:00',
            day_of_week: report.day_of_week || '1',
            day_of_month: report.day_of_month || '1',
            recipients: Array.isArray(report.recipients) ? report.recipients.join(', ') : '',
            export_formats: JSON.stringify(report.export_formats || ['csv']),
            is_active: report.is_active,
        });
        setDialogOpen(true);
    };

    const handleDelete = (id) => {
        Swal.fire({
            title: 'Are you sure?',
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                axios.delete(`/api/scheduled-reports/${id}`)
                    .then(() => {
                        Swal.fire('Deleted!', 'Report has been deleted.', 'success');
                        loadReports();
                    })
                    .catch(() => {
                        Swal.fire('Error!', 'Something went wrong.', 'error');
                    });
            }
        });
    };

    const toggleActive = async (id, currentStatus) => {
        await axios.patch(`/api/scheduled-reports/${id}/toggle`, { is_active: !currentStatus });
        loadReports();
    };

    const resetForm = () => {
        setFormData({
            name: '',
            report_type: 'sales',
            frequency: 'daily',
            time_of_day: '08:00',
            day_of_week: '1',
            day_of_month: '1',
            recipients: '',
            export_formats: '["csv"]',
            is_active: true,
        });
    };

    const getFrequencyLabel = (freq) => {
        switch (freq) {
            case 'daily': return 'Daily';
            case 'weekly': return 'Weekly';
            case 'monthly': return 'Monthly';
            default: return freq;
        }
    };

    const getTypeLabel = (type) => {
        const found = reportTypes.find(t => t.value === type);
        return found ? found.label : type;
    };

    return (
        <AuthenticatedLayout>
            <Head title="Scheduled Reports" />
            <Box sx={{ maxWidth: 1200, mx: 'auto', mt: 2 }}>
                <Box display="flex" justifyContent="space-between" alignItems="center" mb={3}>
                    <Typography variant="h5" fontWeight="bold">
                        Scheduled Reports
                    </Typography>
                    <Box display="flex" gap={1}>
                        <Button variant="outlined" startIcon={<RefreshIcon />} onClick={loadReports} disabled={loading}>
                            REFRESH
                        </Button>
                        <Button variant="contained" startIcon={<AddCircleIcon />} onClick={() => { setEditingId(null); resetForm(); setDialogOpen(true); }}>
                            NEW SCHEDULE
                        </Button>
                    </Box>
                </Box>

                <Paper sx={{ width: '100%' }}>
                    {reports.length === 0 ? (
                        <Box sx={{ textAlign: 'center', py: 8 }}>
                            <Typography variant="h6" color="text.secondary">
                                No scheduled reports yet
                            </Typography>
                            <Typography variant="body2" color="text.secondary" sx={{ mt: 1 }}>
                                Create a schedule to automatically generate and email reports.
                            </Typography>
                        </Box>
                    ) : (
                        <TableContainer>
                            <Table>
                                <TableHead>
                                    <TableRow>
                                        <TableCell>Name</TableCell>
                                        <TableCell>Report Type</TableCell>
                                        <TableCell>Frequency</TableCell>
                                        <TableCell>Time</TableCell>
                                        <TableCell>Recipients</TableCell>
                                        <TableCell>Status</TableCell>
                                        <TableCell>Last Run</TableCell>
                                        <TableCell align="right">Actions</TableCell>
                                    </TableRow>
                                </TableHead>
                                <TableBody>
                                    {reports.map((report) => (
                                        <TableRow key={report.id} hover>
                                            <TableCell>
                                                <Typography variant="subtitle2" fontWeight="bold">
                                                    {report.name}
                                                </Typography>
                                            </TableCell>
                                            <TableCell>
                                                <Chip label={getTypeLabel(report.report_type)} size="small" variant="outlined" />
                                            </TableCell>
                                            <TableCell>{getFrequencyLabel(report.frequency)}</TableCell>
                                            <TableCell>{report.time_of_day}</TableCell>
                                            <TableCell>
                                                {(report.recipients || []).slice(0, 2).join(', ')}
                                                {(report.recipients || []).length > 2 && ` +${(report.recipients || []).length - 2}`}
                                            </TableCell>
                                            <TableCell>
                                                <Chip
                                                    label={report.is_active ? 'Active' : 'Paused'}
                                                    size="small"
                                                    color={report.is_active ? 'success' : 'default'}
                                                />
                                            </TableCell>
                                            <TableCell>
                                                {report.last_run_at ? dayjs(report.last_run_at).format('YYYY-MM-DD HH:mm') : 'Never'}
                                            </TableCell>
                                            <TableCell align="right">
                                                <IconButton size="small" onClick={() => toggleActive(report.id, report.is_active)} title={report.is_active ? 'Pause' : 'Resume'}>
                                                    {report.is_active ? <PauseIcon fontSize="small" /> : <PlayArrowIcon fontSize="small" />}
                                                </IconButton>
                                                <IconButton size="small" color="primary" onClick={() => handleEdit(report)}>
                                                    <PlayArrowIcon fontSize="small" />
                                                </IconButton>
                                                <IconButton size="small" color="error" onClick={() => handleDelete(report.id)}>
                                                    <DeleteIcon fontSize="small" />
                                                </IconButton>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </TableContainer>
                    )}
                </Paper>
            </Box>

            <ScheduleDialog
                open={dialogOpen}
                setOpen={setDialogOpen}
                formData={formData}
                setFormData={setFormData}
                onSubmit={handleSubmit}
                editingId={editingId}
                frequencies={frequencies}
                reportTypes={reportTypes}
            />
        </AuthenticatedLayout>
    );
}

function ScheduleDialog({ open, setOpen, formData, setFormData, onSubmit, editingId, frequencies, reportTypes }) {
    const handleChange = (e) => {
        const { name, value } = e.target;
        setFormData({ ...formData, [name]: value });
    };

    return (
        <Dialog open={open} onClose={() => setOpen(false)} maxWidth="sm" fullWidth>
            <DialogTitle>{editingId ? 'Edit Schedule' : 'New Scheduled Report'}</DialogTitle>
            <form onSubmit={onSubmit}>
                <DialogContent>
                    <Grid container spacing={2}>
                        <Grid size={12}>
                            <TextField fullWidth label="Report Name" size="small" name="name" value={formData.name} onChange={handleChange} required />
                        </Grid>
                        <Grid size={{ xs: 6 }}>
                            <FormControl fullWidth size="small">
                                <InputLabel>Report Type</InputLabel>
                                <Select name="report_type" value={formData.report_type} label="Report Type" onChange={handleChange}>
                                    {reportTypes.map((t) => <MenuItem key={t.value} value={t.value}>{t.label}</MenuItem>)}
                                </Select>
                            </FormControl>
                        </Grid>
                        <Grid size={{ xs: 6 }}>
                            <FormControl fullWidth size="small">
                                <InputLabel>Frequency</InputLabel>
                                <Select name="frequency" value={formData.frequency} label="Frequency" onChange={handleChange}>
                                    {frequencies.map((f) => <MenuItem key={f.value} value={f.value}>{f.label}</MenuItem>)}
                                </Select>
                            </FormControl>
                        </Grid>
                        <Grid size={{ xs: 6 }}>
                            <TextField fullWidth label="Time" type="time" size="small" name="time_of_day" value={formData.time_of_day} onChange={handleChange} slotProps={{ inputLabel: { shrink: true } }} />
                        </Grid>
                        <Grid size={{ xs: 6 }}>
                            <TextField fullWidth label="Recipients (comma separated)" size="small" name="recipients" value={formData.recipients} onChange={handleChange} placeholder="email1@example.com, email2@example.com" />
                        </Grid>
                        <Grid size={12}>
                            <TextField fullWidth label="Export Formats (JSON array)" size="small" name="export_formats" value={formData.export_formats} onChange={handleChange} placeholder='["csv", "pdf"]' />
                        </Grid>
                        <Grid size={12}>
                            <FormControlLabel
                                control={<Switch name="is_active" checked={formData.is_active} onChange={(e) => setFormData({ ...formData, is_active: e.target.checked })} />}
                                label="Active"
                            />
                        </Grid>
                    </Grid>
                </DialogContent>
                <DialogActions sx={{ px: 3, pb: 2 }}>
                    <Button onClick={() => setOpen(false)}>Cancel</Button>
                    <Button type="submit" variant="contained">{editingId ? 'Update' : 'Create'}</Button>
                </DialogActions>
            </form>
        </Dialog>
    );
}
