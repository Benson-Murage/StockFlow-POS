import * as React from "react";
import { useState, useEffect } from "react";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout";
import { Head, router } from "@inertiajs/react";
import Grid from "@mui/material/Grid";
import {
    Button,
    Box,
    TextField,
    Chip,
    MenuItem,
    Typography,
    Paper,
    Table,
    TableBody,
    TableCell,
    TableContainer,
    TableHead,
    TableRow,
    IconButton,
    Tooltip,
    Collapse,
} from "@mui/material";
import {
    Visibility as ViewIcon,
    Download as DownloadIcon,
    ExpandMore as ExpandMoreIcon,
    ChevronRight as ChevronRightIcon,
} from "@mui/icons-material";
import Swal from "sweetalert2";
import numeral from "numeral";
import dayjs from "dayjs";

export default function AuditLog({ auditLogs, users, filters }) {
    const [searchTerms, setSearchTerms] = useState({
        user_id: filters.user_id || "",
        action: filters.action || "",
        model_type: filters.model_type || "",
        start_date: filters.start_date || dayjs().startOf('month').format('YYYY-MM-DD'),
        end_date: filters.end_date || dayjs().format('YYYY-MM-DD'),
        search: filters.search || "",
    });

    const [expandedRows, setExpandedRows] = useState(new Set());

    const handleSearchChange = (e) => {
        const { name, value } = e.target;
        setSearchTerms((prev) => ({ ...prev, [name]: value }));
    };

    useEffect(() => {
        const timer = setTimeout(() => {
            router.get(
                "/audit-log",
                searchTerms,
                { preserveState: true, preserveScroll: true, only: ["auditLogs"] }
            );
        }, 500);

        return () => clearTimeout(timer);
    }, [searchTerms]);

    const handleExport = () => {
        const query = new URLSearchParams();
        Object.entries(searchTerms).forEach(([key, value]) => {
            if (value) query.append(key, value);
        });
        window.location.href = `/audit-log/export?${query.toString()}`;
    };

    const toggleRowExpand = (id) => {
        setExpandedRows((prev) => {
            const next = new Set(prev);
            if (next.has(id)) {
                next.delete(id);
            } else {
                next.add(id);
            }
            return next;
        });
    };

    const getActionColor = (action) => {
        switch (action) {
            case 'created':
            case 'login':
                return 'success';
            case 'updated':
                return 'warning';
            case 'deleted':
            case 'login_failed':
            case 'login_lockout':
                return 'error';
            case 'logout':
                return 'default';
            default:
                return 'primary';
        }
    };

    const formatJson = (data) => {
        if (!data) return 'N/A';
        try {
            return JSON.stringify(data, null, 2);
        } catch (e) {
            return String(data);
        }
    };

    const truncateText = (text, maxLength = 100) => {
        if (!text) return 'N/A';
        const str = typeof text === 'string' ? text : JSON.stringify(text);
        if (str.length <= maxLength) return str;
        return str.substring(0, maxLength) + '...';
    };

    return (
        <AuthenticatedLayout>
            <Head title="Audit Log" />
            <Grid container spacing={2} sx={{ width: "100%", mt: 1 }} alignItems="center">
                <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                    <TextField
                        select
                        label="User"
                        name="user_id"
                        value={searchTerms.user_id}
                        onChange={handleSearchChange}
                        fullWidth
                        size="small"
                    >
                        <MenuItem value="">All Users</MenuItem>
                        {users.map((user) => (
                            <MenuItem key={user.id} value={user.id}>
                                {user.name} ({user.email})
                            </MenuItem>
                        ))}
                    </TextField>
                </Grid>
                <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                    <TextField
                        label="Action"
                        name="action"
                        value={searchTerms.action}
                        onChange={handleSearchChange}
                        fullWidth
                        size="small"
                        placeholder="e.g. created, updated, deleted"
                    />
                </Grid>
                <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                    <TextField
                        label="Model"
                        name="model_type"
                        value={searchTerms.model_type}
                        onChange={handleSearchChange}
                        fullWidth
                        size="small"
                        placeholder="e.g. Sale, Product"
                    />
                </Grid>
                <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                    <TextField
                        label="Start Date"
                        name="start_date"
                        type="date"
                        value={searchTerms.start_date}
                        onChange={handleSearchChange}
                        fullWidth
                        size="small"
                        InputLabelProps={{ shrink: true }}
                    />
                </Grid>
                <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                    <TextField
                        label="End Date"
                        name="end_date"
                        type="date"
                        value={searchTerms.end_date}
                        onChange={handleSearchChange}
                        fullWidth
                        size="small"
                        InputLabelProps={{ shrink: true }}
                    />
                </Grid>
                <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                    <TextField
                        label="Search"
                        name="search"
                        value={searchTerms.search}
                        onChange={handleSearchChange}
                        fullWidth
                        size="small"
                        placeholder="IP, URL, model..."
                    />
                </Grid>
                <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                    <Button
                        variant="contained"
                        color="success"
                        onClick={handleExport}
                        startIcon={<DownloadIcon />}
                        fullWidth
                    >
                        Export CSV
                    </Button>
                </Grid>
            </Grid>

            <Box className="py-4 w-full" sx={{ display: "grid", height: "calc(100vh - 220px)" }}>
                <TableContainer component={Paper} sx={{ maxHeight: "100%", overflow: "auto" }}>
                    <Table stickyHeader size="small">
                        <TableHead>
                            <TableRow>
                                <TableCell sx={{ width: 50 }} />
                                <TableCell sx={{ width: 50 }}>ID</TableCell>
                                <TableCell sx={{ width: 150 }}>Date</TableCell>
                                <TableCell sx={{ width: 180 }}>User</TableCell>
                                <TableCell sx={{ width: 120 }}>Action</TableCell>
                                <TableCell sx={{ width: 150 }}>Model</TableCell>
                                <TableCell sx={{ width: 100 }}>Model ID</TableCell>
                                <TableCell sx={{ width: 140 }}>IP Address</TableCell>
                                <TableCell sx={{ minWidth: 200 }}>URL</TableCell>
                                <TableCell sx={{ width: 80 }}>Method</TableCell>
                                <TableCell sx={{ width: 80 }}>Details</TableCell>
                            </TableRow>
                        </TableHead>
                        <TableBody>
                            {auditLogs?.data?.length === 0 && (
                                <TableRow>
                                    <TableCell colSpan={11} align="center" sx={{ py: 4 }}>
                                        <Typography color="textSecondary">
                                            No audit log entries found
                                        </Typography>
                                    </TableCell>
                                </TableRow>
                            )}
                            {auditLogs?.data?.map((log) => (
                                <TableRow key={log.id} hover>
                                    <TableCell>
                                        <IconButton
                                            size="small"
                                            onClick={() => toggleRowExpand(log.id)}
                                        >
                                            {expandedRows.has(log.id) ? (
                                                <ExpandMoreIcon />
                                            ) : (
                                                <ChevronRightIcon />
                                            )}
                                        </IconButton>
                                    </TableCell>
                                    <TableCell>{log.id}</TableCell>
                                    <TableCell>
                                        {dayjs(log.created_at).format("YYYY-MM-DD HH:mm:ss")}
                                    </TableCell>
                                    <TableCell>
                                        {log.user_name || (
                                            <Typography color="textSecondary" fontStyle="italic">
                                                System
                                            </Typography>
                                        )}
                                    </TableCell>
                                    <TableCell>
                                        <Chip
                                            label={log.action}
                                            color={getActionColor(log.action)}
                                            size="small"
                                        />
                                    </TableCell>
                                    <TableCell>
                                        {log.model_type ? classBasename(log.model_type) : "N/A"}
                                    </TableCell>
                                    <TableCell>{log.model_id || "N/A"}</TableCell>
                                    <TableCell>
                                        <Typography variant="body2" fontFamily="monospace">
                                            {log.ip_address || "N/A"}
                                        </Typography>
                                    </TableCell>
                                    <TableCell>
                                        <Tooltip title={log.url || ""} placement="top">
                                            <Typography
                                                variant="body2"
                                                sx={{
                                                    maxWidth: 250,
                                                    overflow: "hidden",
                                                    textOverflow: "ellipsis",
                                                    whiteSpace: "nowrap",
                                                }}
                                            >
                                                {log.url || "N/A"}
                                            </Typography>
                                        </Tooltip>
                                    </TableCell>
                                    <TableCell>
                                        <Chip
                                            label={log.method || "N/A"}
                                            size="small"
                                            variant="outlined"
                                        />
                                    </TableCell>
                                    <TableCell>
                                        <Tooltip title="View details" placement="top">
                                            <IconButton
                                                size="small"
                                                onClick={() => toggleRowExpand(log.id)}
                                            >
                                                <ViewIcon fontSize="small" />
                                            </IconButton>
                                        </Tooltip>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </TableContainer>
            </Box>

            {auditLogs?.data?.map((log) => (
                <Collapse in={expandedRows.has(log.id)} timeout="auto" unmountOnExit>
                    <Paper sx={{ mt: 1, p: 2, mb: 1 }} variant="outlined">
                        <Grid container spacing={2}>
                            <Grid size={{ xs: 12, md: 6 }}>
                                <Typography variant="subtitle2" gutterBottom>
                                    <strong>Old Values:</strong>
                                </Typography>
                                <Paper
                                    sx={{
                                        p: 1.5,
                                        bgcolor: "#f5f5f5",
                                        maxHeight: 300,
                                        overflow: "auto",
                                    }}
                                    variant="outlined"
                                >
                                    <pre
                                        style={{
                                            margin: 0,
                                            fontSize: "0.75rem",
                                            whiteSpace: "pre-wrap",
                                            wordBreak: "break-word",
                                        }}
                                    >
                                        {formatJson(log.old_values)}
                                    </pre>
                                </Paper>
                            </Grid>
                            <Grid size={{ xs: 12, md: 6 }}>
                                <Typography variant="subtitle2" gutterBottom>
                                    <strong>New Values:</strong>
                                </Typography>
                                <Paper
                                    sx={{
                                        p: 1.5,
                                        bgcolor: "#f5f5f5",
                                        maxHeight: 300,
                                        overflow: "auto",
                                    }}
                                    variant="outlined"
                                >
                                    <pre
                                        style={{
                                            margin: 0,
                                            fontSize: "0.75rem",
                                            whiteSpace: "pre-wrap",
                                            wordBreak: "break-word",
                                        }}
                                    >
                                        {formatJson(log.new_values)}
                                    </pre>
                                </Paper>
                            </Grid>
                            <Grid size={{ xs: 12 }}>
                                <Typography variant="subtitle2" gutterBottom>
                                    <strong>User Agent:</strong>
                                </Typography>
                                <Typography variant="body2" color="textSecondary">
                                    {log.user_agent || "N/A"}
                                </Typography>
                            </Grid>
                        </Grid>
                    </Paper>
                </Collapse>
            ))}
        </AuthenticatedLayout>
    );
}

function classBasename(classPath) {
    if (!classPath) return "N/A";
    const parts = classPath.split("\\");
    return parts[parts.length - 1];
}
