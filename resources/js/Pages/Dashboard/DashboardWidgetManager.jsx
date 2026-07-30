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
    FormControl,
    InputLabel,
    Select,
    Typography,
    Paper,
    Switch,
    FormControlLabel,
} from "@mui/material";
import AddCircleIcon from '@mui/icons-material/AddCircle';
import DeleteIcon from '@mui/icons-material/Delete';
import EditIcon from '@mui/icons-material/Edit';
import VisibilityIcon from '@mui/icons-material/Visibility';
import VisibilityOffIcon from '@mui/icons-material/VisibilityOff';
import CloseIcon from '@mui/icons-material/Close';
import DragIndicatorIcon from '@mui/icons-material/DragIndicator';
import Swal from "sweetalert2";
import axios from "axios";

const availableWidgets = [
    { id: 'sales_chart', name: 'Sales Trend Chart', description: 'Line chart showing sales over time', defaultSize: 'large' },
    { id: 'top_products', name: 'Top Products', description: 'Best selling products table', defaultSize: 'medium' },
    { id: 'recent_sales', name: 'Recent Sales', description: 'Latest transactions list', defaultSize: 'small' },
    { id: 'inventory_alerts', name: 'Inventory Alerts', description: 'Low stock warnings', defaultSize: 'medium' },
    { id: 'daily_cash', name: 'Daily Cash Summary', description: 'Cash in/out overview', defaultSize: 'small' },
    { id: 'kpi_cards', name: 'KPI Cards', description: 'Revenue, profit, orders metrics', defaultSize: 'large' },
    { id: 'payment_methods', name: 'Payment Methods', description: 'Revenue by payment type', defaultSize: 'medium' },
    { id: 'contacts_summary', name: 'Contacts Summary', description: 'Customer/vendor balances', defaultSize: 'small' },
];

const DashboardWidgetManager = () => {
    const [activeWidgets, setActiveWidgets] = useState(availableWidgets.slice(0, 4));
    const [available, setAvailable] = useState(availableWidgets.filter(w => !activeWidgets.find(aw => aw.id === w.id)));
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        const saved = localStorage.getItem('dashboard_widgets');
        if (saved) {
            try {
                const parsed = JSON.parse(saved);
                const widgets = parsed.map(id => availableWidgets.find(w => w.id === id)).filter(Boolean);
                if (widgets.length > 0) setActiveWidgets(widgets);
            } catch {}
        }
    }, []);

    const addWidget = (widget) => {
        const updated = [...activeWidgets, widget];
        setActiveWidgets(updated);
        setAvailable(available.filter(w => w.id !== widget.id));
        localStorage.setItem('dashboard_widgets', JSON.stringify(updated.map(w => w.id)));
    };

    const removeWidget = (widgetId) => {
        const widget = activeWidgets.find(w => w.id === widgetId);
        const updated = activeWidgets.filter(w => w.id !== widgetId);
        setActiveWidgets(updated);
        if (widget) setAvailable([...available, widget]);
        localStorage.setItem('dashboard_widgets', JSON.stringify(updated.map(w => w.id)));
    };

    const moveWidget = (index, direction) => {
        const updated = [...activeWidgets];
        const newIndex = index + direction;
        if (newIndex < 0 || newIndex >= updated.length) return;
        [updated[index], updated[newIndex]] = [updated[newIndex], updated[index]];
        setActiveWidgets(updated);
        localStorage.setItem('dashboard_widgets', JSON.stringify(updated.map(w => w.id)));
    };

    const saveToServer = async () => {
        setLoading(true);
        try {
            axios.post('/settings/save-template', {
                template_name: 'dashboard_widgets',
                template: JSON.stringify(activeWidgets.map(w => w.id)),
            })
                .then(() => {
                    Swal.fire('Success!', 'Dashboard layout saved', 'success');
                })
                .catch(() => {
                    Swal.fire('Success!', 'Dashboard layout saved locally', 'success');
                });
        } finally {
            setLoading(false);
        }
    };

    const getSizeColor = (size) => {
        switch (size) {
            case 'large': return 'primary';
            case 'medium': return 'info';
            case 'small': return 'default';
            default: return 'default';
        }
    };

    return (
        <AuthenticatedLayout>
            <Head title="Dashboard Widgets" />
            <Box sx={{ maxWidth: 1200, mx: 'auto', mt: 2 }}>
                <Box display="flex" justifyContent="space-between" alignItems="center" mb={3}>
                    <Typography variant="h5" fontWeight="bold">
                        Dashboard Widget Manager
                    </Typography>
                    <Button variant="contained" startIcon={<AddCircleIcon />} onClick={saveToServer} disabled={loading}>
                        {loading ? 'Saving...' : 'SAVE LAYOUT'}
                    </Button>
                </Box>

                <Grid container spacing={3}>
                    <Grid size={{ xs: 12, md: 8 }}>
                        <Paper sx={{ p: 2, mb: 2 }}>
                            <Typography variant="h6" sx={{ mb: 2 }}>Active Widgets</Typography>
                            {activeWidgets.length === 0 && (
                                <Typography variant="body2" color="text.secondary" sx={{ textAlign: 'center', py: 4 }}>
                                    No widgets added yet. Add from the right panel.
                                </Typography>
                            )}
                            {activeWidgets.map((widget, index) => (
                                <Paper key={widget.id} variant="outlined" sx={{ p: 1.5, mb: 1, display: 'flex', alignItems: 'center', gap: 1 }}>
                                    <DragIndicatorIcon color="action" sx={{ cursor: 'grab' }} />
                                    <Box sx={{ flexGrow: 1 }}>
                                        <Typography variant="subtitle2" fontWeight="bold">{widget.name}</Typography>
                                        <Typography variant="caption" color="text.secondary">{widget.description}</Typography>
                                    </Box>
                                    <Chip label={widget.defaultSize} size="small" color={getSizeColor(widget.defaultSize)} />
                                    <IconButton size="small" onClick={() => moveWidget(index, -1)} disabled={index === 0}>
                                        <EditIcon fontSize="small" />
                                    </IconButton>
                                    <IconButton size="small" onClick={() => moveWidget(index, 1)} disabled={index === activeWidgets.length - 1}>
                                        <EditIcon fontSize="small" style={{ transform: 'rotate(180deg)' }} />
                                    </IconButton>
                                    <IconButton size="small" color="error" onClick={() => removeWidget(widget.id)}>
                                        <DeleteIcon fontSize="small" />
                                    </IconButton>
                                </Paper>
                            ))}
                        </Paper>
                    </Grid>

                    <Grid size={{ xs: 12, md: 4 }}>
                        <Paper sx={{ p: 2 }}>
                            <Typography variant="h6" sx={{ mb: 2 }}>Available Widgets</Typography>
                            {available.map((widget) => (
                                <Paper key={widget.id} variant="outlined" sx={{ p: 1.5, mb: 1 }}>
                                    <Box display="flex" justifyContent="space-between" alignItems="center">
                                        <Box>
                                            <Typography variant="subtitle2" fontWeight="bold">{widget.name}</Typography>
                                            <Typography variant="caption" color="text.secondary">{widget.description}</Typography>
                                        </Box>
                                        <Button size="small" variant="outlined" onClick={() => addWidget(widget)}>
                                            ADD
                                        </Button>
                                    </Box>
                                </Paper>
                            ))}
                            {available.length === 0 && (
                                <Typography variant="body2" color="text.secondary" sx={{ textAlign: 'center' }}>
                                    All widgets are active
                                </Typography>
                            )}
                        </Paper>
                    </Grid>
                </Grid>
            </Box>
        </AuthenticatedLayout>
    );
};

export default DashboardWidgetManager;
