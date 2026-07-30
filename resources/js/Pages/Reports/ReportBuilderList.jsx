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
    TableContainer,
    TableHead,
    TableRow,
} from "@mui/material";
import AddCircleIcon from '@mui/icons-material/AddCircle';
import DeleteIcon from '@mui/icons-material/Delete';
import PlayArrowIcon from '@mui/icons-material/PlayArrow';
import RefreshIcon from '@mui/icons-material/Refresh';
import dayjs from "dayjs";
import Swal from "sweetalert2";
import axios from "axios";

export default function ReportBuilder({ reports }) {
    const [savedReports, setSavedReports] = useState(reports || []);
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        setSavedReports(reports || []);
    }, [reports]);

    const refreshReports = () => {
        setLoading(true);
        axios.get('/reports/saved')
            .then((response) => {
                setSavedReports(response.data.reports);
            })
            .catch(() => {})
            .finally(() => setLoading(false));
    };

    const runReport = (report) => {
        router.visit(`/reports/builder?run=${report.id}`);
    };

    const deleteReport = (report) => {
        Swal.fire({
            title: 'Are you sure?',
            text: `Delete report "${report.name}"?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                axios.delete(`/reports/saved/${report.id}`)
                    .then(() => {
                        Swal.fire('Deleted!', 'Report has been deleted.', 'success');
                        refreshReports();
                    })
                    .catch(() => {
                        Swal.fire('Error!', 'Something went wrong.', 'error');
                    });
            }
        });
    };

    const getTypeColor = (type) => {
        switch (type) {
            case 'sales': return 'primary';
            case 'inventory': return 'success';
            case 'contacts': return 'info';
            case 'payments': return 'warning';
            case 'employees': return 'secondary';
            default: return 'default';
        }
    };

    return (
        <AuthenticatedLayout>
            <Head title="Report Builder" />
            <Box sx={{ maxWidth: 1200, mx: 'auto', mt: 2 }}>
                <Box display="flex" justifyContent="space-between" alignItems="center" mb={3}>
                    <Typography variant="h5" fontWeight="bold">
                        Report Builder
                    </Typography>
                    <Box display="flex" gap={1}>
                        <Button variant="outlined" startIcon={<RefreshIcon />} onClick={refreshReports} disabled={loading}>
                            REFRESH
                        </Button>
                        <Button variant="contained" startIcon={<AddCircleIcon />} href="/reports/builder">
                            CREATE REPORT
                        </Button>
                    </Box>
                </Box>

                <Paper sx={{ width: '100%' }}>
                    {savedReports.length === 0 ? (
                        <Box sx={{ textAlign: 'center', py: 8 }}>
                            <Typography variant="h6" color="text.secondary">
                                No saved reports yet
                            </Typography>
                            <Typography variant="body2" color="text.secondary" sx={{ mt: 1 }}>
                                Create a new report using the Report Builder to get started.
                            </Typography>
                            <Button variant="contained" startIcon={<AddCircleIcon />} href="/reports/builder" sx={{ mt: 2 }}>
                                CREATE YOUR FIRST REPORT
                            </Button>
                        </Box>
                    ) : (
                        <TableContainer>
                            <Table>
                                <TableHead>
                                    <TableRow>
                                        <TableCell>Report Name</TableCell>
                                        <TableCell>Type</TableCell>
                                        <TableCell>Metrics</TableCell>
                                        <TableCell>Created</TableCell>
                                        <TableCell align="right">Actions</TableCell>
                                    </TableRow>
                                </TableHead>
                                <TableBody>
                                    {savedReports.map((report) => (
                                        <TableRow key={report.id} hover>
                                            <TableCell>
                                                <Typography variant="subtitle2" fontWeight="bold">
                                                    {report.name}
                                                </Typography>
                                            </TableCell>
                                            <TableCell>
                                                <Chip label={report.type} size="small" color={getTypeColor(report.type)} variant="outlined" />
                                            </TableCell>
                                            <TableCell>
                                                {(report.metrics || []).map((m, idx) => (
                                                    <Chip key={idx} label={m} size="small" variant="outlined" sx={{ mr: 0.5 }} />
                                                ))}
                                            </TableCell>
                                            <TableCell>
                                                {report.created_at ? dayjs(report.created_at).format('YYYY-MM-DD') : '-'}
                                            </TableCell>
                                            <TableCell align="right">
                                                <IconButton size="small" color="primary" onClick={() => runReport(report)} title="Run Report">
                                                    <PlayArrowIcon fontSize="small" />
                                                </IconButton>
                                                <IconButton size="small" color="error" onClick={() => deleteReport(report)} title="Delete Report">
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
        </AuthenticatedLayout>
    );
}
