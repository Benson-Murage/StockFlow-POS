import * as React from "react";
import { useState, useEffect } from "react";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout";
import { Head } from "@inertiajs/react";
import Grid from "@mui/material/Grid";
import {
    Button,
    Box,
    TextField,
    IconButton,
    Chip,
    MenuItem,
    FormControl,
    InputLabel,
    Select,
    Typography,
    Paper,
} from "@mui/material";
import AddCircleIcon from '@mui/icons-material/AddCircle';
import DeleteIcon from '@mui/icons-material/Delete';
import SaveIcon from '@mui/icons-material/Save';
import VisibilityIcon from '@mui/icons-material/Visibility';
import dayjs from "dayjs";
import Swal from "sweetalert2";
import axios from "axios";
import numeral from "numeral";

const ReportBuilder = () => {
    const [reports, setReports] = useState([]);
    const [reportName, setReportName] = useState('');
    const [reportType, setReportType] = useState('sales');
    const [dateRange, setDateRange] = useState({ start: '', end: '' });
    const [groupBy, setGroupBy] = useState('day');
    const [metrics, setMetrics] = useState(['revenue']);
    const [filters, setFilters] = useState({ store: '', contact: '', payment_method: '' });
    const [previewData, setPreviewData] = useState([]);
    const [loading, setLoading] = useState(false);

    const reportTemplates = [
        { id: 'sales_summary', name: 'Sales Summary', type: 'sales', metrics: ['revenue', 'quantity', 'profit'] },
        { id: 'inventory_status', name: 'Inventory Status', type: 'inventory', metrics: ['stock', 'value'] },
        { id: 'contact_ledger', name: 'Contact Ledger', type: 'contacts', metrics: ['balance', 'payments'] },
        { id: 'payment_analysis', name: 'Payment Analysis', type: 'payments', metrics: ['revenue', 'transaction_count'] },
        { id: 'employee_payroll', name: 'Employee Payroll', type: 'employees', metrics: ['net_salary', 'allowances', 'deductions'] },
    ];

    const loadPreview = async () => {
        setLoading(true);
        try {
            const params = new URLSearchParams({
                type: reportType,
                start_date: dateRange.start,
                end_date: dateRange.end,
                group_by: groupBy,
                store: filters.store,
                contact: filters.contact,
                payment_method: filters.payment_method,
            });

            const response = await axios.get(`/reports/builder/preview?${params}`);
            setPreviewData(response.data.data || []);
        } catch (error) {
            Swal.fire('Error', 'Failed to load preview', 'error');
        } finally {
            setLoading(false);
        }
    };

    const saveReport = async () => {
        if (!reportName) {
            Swal.fire('Error', 'Please enter a report name', 'error');
            return;
        }

        const payload = {
            name: reportName,
            type: reportType,
            date_range: dateRange,
            group_by: groupBy,
            metrics,
            filters,
            preview_data: previewData,
        };

            axios.post('/reports/builder', payload)
            .then((response) => {
                Swal.fire('Success!', 'Report saved successfully', 'success');
                setReports([...reports, response.data.data]);
            })
            .catch((error) => {
                Swal.fire('Error', 'Failed to save report', 'error');
            });
    };

    return (
        <AuthenticatedLayout>
            <Head title="Report Builder" />
            <Grid container spacing={2} sx={{ width: "100%" }} justifyContent={"end"}>
                <Grid size={{ xs: 12, sm: 6, md: 4 }}>
                    <TextField
                        label="Report Name"
                        fullWidth
                        size="small"
                        value={reportName}
                        onChange={(e) => setReportName(e.target.value)}
                    />
                </Grid>
                <Grid size={{ xs: 12, sm: 6, md: 4 }}>
                    <TextField
                        label="Report Type"
                        select
                        fullWidth
                        size="small"
                        value={reportType}
                        onChange={(e) => setReportType(e.target.value)}
                    >
                        {reportTemplates.map((t) => (
                            <MenuItem key={t.id} value={t.type}>{t.name}</MenuItem>
                        ))}
                    </TextField>
                </Grid>
                <Grid size={{ xs: 12, sm: 6, md: 4 }}>
                    <Button
                        variant="contained"
                        startIcon={<AddCircleIcon />}
                        onClick={loadPreview}
                        fullWidth
                    >
                        LOAD PREVIEW
                    </Button>
                </Grid>
            </Grid>

            <Box sx={{ mt: 2, display: 'grid', gap: 2 }}>
                <Paper sx={{ p: 2 }}>
                    <Typography variant="h6" sx={{ mb: 1 }}>Configuration</Typography>
                    <Grid container spacing={2}>
                        <Grid size={{ xs: 12, sm: 6 }}>
                            <TextField
                                label="Start Date"
                                type="date"
                                size="small"
                                fullWidth
                                value={dateRange.start}
                                onChange={(e) => setDateRange({ ...dateRange, start: e.target.value })}
                                slotProps={{ inputLabel: { shrink: true } }}
                            />
                        </Grid>
                        <Grid size={{ xs: 12, sm: 6 }}>
                            <TextField
                                label="End Date"
                                type="date"
                                size="small"
                                fullWidth
                                value={dateRange.end}
                                onChange={(e) => setDateRange({ ...dateRange, end: e.target.value })}
                                slotProps={{ inputLabel: { shrink: true } }}
                            />
                        </Grid>
                        <Grid size={{ xs: 12, sm: 6 }}>
                            <TextField
                                label="Group By"
                                select
                                fullWidth
                                size="small"
                                value={groupBy}
                                onChange={(e) => setGroupBy(e.target.value)}
                            >
                                <MenuItem value="day">Day</MenuItem>
                                <MenuItem value="week">Week</MenuItem>
                                <MenuItem value="month">Month</MenuItem>
                                <MenuItem value="year">Year</MenuItem>
                            </TextField>
                        </Grid>
                        <Grid size={{ xs: 12, sm: 6 }}>
                            <FormControl fullWidth size="small">
                                <InputLabel>Store</InputLabel>
                                <Select
                                    value={filters.store}
                                    label="Store"
                                    onChange={(e) => setFilters({ ...filters, store: e.target.value })}
                                >
                                    <MenuItem value="">All Stores</MenuItem>
                                    <MenuItem value="1">Store 1</MenuItem>
                                </Select>
                            </FormControl>
                        </Grid>
                    </Grid>
                </Paper>

                {previewData.length > 0 && (
                    <Paper sx={{ p: 2 }}>
                        <Box display="flex" justifyContent="space-between" alignItems="center" mb={1}>
                            <Typography variant="h6">Preview ({previewData.length} records)</Typography>
                            <Button variant="outlined" startIcon={<SaveIcon />} onClick={saveReport}>
                                SAVE REPORT
                            </Button>
                        </Box>
                        <Box sx={{ maxHeight: 400, overflow: 'auto' }}>
                            <pre style={{ fontSize: '0.85rem' }}>
                                {JSON.stringify(previewData, null, 2)}
                            </pre>
                        </Box>
                    </Paper>
                )}
            </Box>
        </AuthenticatedLayout>
    );
};

export default ReportBuilder;
