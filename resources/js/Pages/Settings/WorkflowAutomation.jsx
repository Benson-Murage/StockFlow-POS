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
    Typography,
    Paper,
    FormControl,
    InputLabel,
    Select,
    Switch,
    FormControlLabel,
    Dialog,
    DialogTitle,
    DialogContent,
    DialogActions,
    Accordion,
    AccordionSummary,
    AccordionDetails,
} from "@mui/material";
import AddCircleIcon from '@mui/icons-material/AddCircle';
import DeleteIcon from '@mui/icons-material/Delete';
import EditIcon from '@mui/icons-material/Edit';
import PlayArrowIcon from '@mui/icons-material/PlayArrow';
import PauseIcon from '@mui/icons-material/Pause';
import ExpandMoreIcon from '@mui/icons-material/ExpandMore';
import dayjs from "dayjs";
import Swal from "sweetalert2";
import axios from "axios";

const triggers = [
    { value: 'sale_created', label: 'Sale Created' },
    { value: 'stock_low', label: 'Stock Below Threshold' },
    { value: 'payment_received', label: 'Payment Received' },
    { value: 'customer_registered', label: 'Customer Registered' },
    { value: 'purchase_created', label: 'Purchase Created' },
    { value: 'salary_processed', label: 'Salary Processed' },
];

const actions = [
    { value: 'send_email', label: 'Send Email' },
    { value: 'send_notification', label: 'Send Notification' },
    { value: 'update_field', label: 'Update Field' },
    { value: 'call_webhook', label: 'Call Webhook' },
    { value: 'create_task', label: 'Create Task' },
];

const defaultWorkflows = [
    {
        id: 1,
        name: 'Low Stock Alert',
        trigger: 'stock_low',
        conditions: 'quantity < alert_quantity',
        action: 'send_notification',
        action_payload: { message: 'Stock is low for {{product_name}}' },
        is_active: true,
    },
    {
        id: 2,
        name: 'Welcome New Customer',
        trigger: 'customer_registered',
        conditions: '',
        action: 'send_email',
        action_payload: { template: 'welcome' },
        is_active: true,
    },
    {
        id: 3,
        name: 'Daily Sales Summary',
        trigger: 'sale_created',
        conditions: 'time >= 18:00',
        action: 'send_notification',
        action_payload: { message: 'Daily sales total: {{daily_total}}' },
        is_active: false,
    },
];

const WorkflowAutomation = () => {
    const [workflows, setWorkflows] = useState(defaultWorkflows);
    const [dialogOpen, setDialogOpen] = useState(false);
    const [editingId, setEditingId] = useState(null);
    const [formData, setFormData] = useState({
        name: '',
        trigger: 'sale_created',
        conditions: '',
        action: 'send_notification',
        action_payload: {},
        is_active: true,
    });

    const handleSave = async (e) => {
        e.preventDefault();
        if (!formData.name) {
            Swal.fire('Error', 'Workflow name is required', 'error');
            return;
        }

        try {
            const payload = { ...formData, action_payload: JSON.stringify(formData.action_payload) };
            if (editingId) {
                const updated = workflows.map(w => w.id === editingId ? { ...w, ...payload } : w);
                setWorkflows(updated);
            } else {
                const newWorkflow = { ...payload, id: Date.now() };
                setWorkflows([...workflows, newWorkflow]);
            }
            setDialogOpen(false);
            setEditingId(null);
            setFormData({
                name: '',
                trigger: 'sale_created',
                conditions: '',
                action: 'send_notification',
                action_payload: {},
                is_active: true,
            });
            Swal.fire('Success!', 'Workflow saved', 'success');
        } catch (error) {
            Swal.fire('Error', 'Failed to save workflow', 'error');
        }
    };

    const toggleActive = (id) => {
        setWorkflows(workflows.map(w => w.id === id ? { ...w, is_active: !w.is_active } : w));
    };

    const deleteWorkflow = (id) => {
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
                setWorkflows(workflows.filter(w => w.id !== id));
                Swal.fire('Deleted!', 'Workflow has been deleted.', 'success');
            }
        });
    };

    const openEdit = (workflow) => {
        setEditingId(workflow.id);
        setFormData({
            name: workflow.name,
            trigger: workflow.trigger,
            conditions: workflow.conditions,
            action: workflow.action,
            action_payload: typeof workflow.action_payload === 'string' ? JSON.parse(workflow.action_payload) : workflow.action_payload,
            is_active: workflow.is_active,
        });
        setDialogOpen(true);
    };

    return (
        <AuthenticatedLayout>
            <Head title="Workflow Automation" />
            <Box sx={{ maxWidth: 1200, mx: 'auto', mt: 2 }}>
                <Box display="flex" justifyContent="space-between" alignItems="center" mb={3}>
                    <Typography variant="h5" fontWeight="bold">
                        Workflow Automation
                    </Typography>
                    <Button variant="contained" startIcon={<AddCircleIcon />} onClick={() => { setEditingId(null); setDialogOpen(true); }}>
                        NEW WORKFLOW
                    </Button>
                </Box>

                <Box sx={{ display: 'flex', flexDirection: 'column', gap: 2 }}>
                    {workflows.map((workflow) => (
                        <Accordion key={workflow.id} sx={{ boxShadow: 1 }}>
                            <AccordionSummary expandIcon={<ExpandMoreIcon />}>
                                <Box display="flex" justifyContent="space-between" alignItems="center" width="100%" sx={{ pr: 2 }}>
                                    <Box display="flex" alignItems="center" gap={2}>
                                        <Typography variant="subtitle1" fontWeight="bold">{workflow.name}</Typography>
                                        <Chip label={workflow.trigger} size="small" color="info" variant="outlined" />
                                        <Chip label={workflow.action} size="small" color="secondary" variant="outlined" />
                                    </Box>
                                    <Box display="flex" alignItems="center" gap={1}>
                                        <Chip
                                            label={workflow.is_active ? 'Active' : 'Inactive'}
                                            size="small"
                                            color={workflow.is_active ? 'success' : 'default'}
                                        />
                                        <IconButton size="small" onClick={(e) => { e.stopPropagation(); toggleActive(workflow.id); }}>
                                            {workflow.is_active ? <PauseIcon fontSize="small" /> : <PlayArrowIcon fontSize="small" />}
                                        </IconButton>
                                        <IconButton size="small" onClick={(e) => { e.stopPropagation(); openEdit(workflow); }}>
                                            <EditIcon fontSize="small" />
                                        </IconButton>
                                        <IconButton size="small" color="error" onClick={(e) => { e.stopPropagation(); deleteWorkflow(workflow.id); }}>
                                            <DeleteIcon fontSize="small" />
                                        </IconButton>
                                    </Box>
                                </Box>
                            </AccordionSummary>
                            <AccordionDetails>
                                <Grid container spacing={2}>
                                    <Grid size={{ xs: 12, sm: 6 }}>
                                        <TextField fullWidth label="Trigger" size="small" value={workflow.trigger} disabled />
                                    </Grid>
                                    <Grid size={{ xs: 12, sm: 6 }}>
                                        <TextField fullWidth label="Conditions" size="small" value={workflow.conditions} disabled />
                                    </Grid>
                                    <Grid size={{ xs: 12, sm: 6 }}>
                                        <TextField fullWidth label="Action" size="small" value={workflow.action} disabled />
                                    </Grid>
                                    <Grid size={12}>
                                        <TextField fullWidth label="Action Payload" size="small" value={typeof workflow.action_payload === 'string' ? workflow.action_payload : JSON.stringify(workflow.action_payload)} disabled multiline />
                                    </Grid>
                                </Grid>
                            </AccordionDetails>
                        </Accordion>
                    ))}
                </Box>
            </Box>

            <Dialog open={dialogOpen} onClose={() => setDialogOpen(false)} maxWidth="sm" fullWidth>
                <DialogTitle>{editingId ? 'Edit Workflow' : 'New Workflow'}</DialogTitle>
                <form onSubmit={handleSave}>
                    <DialogContent>
                        <Grid container spacing={2}>
                            <Grid size={12}>
                                <TextField
                                    fullWidth
                                    label="Workflow Name"
                                    size="small"
                                    value={formData.name}
                                    onChange={(e) => setFormData({ ...formData, name: e.target.value })}
                                />
                            </Grid>
                            <Grid size={{ xs: 12, sm: 6 }}>
                                <FormControl fullWidth size="small">
                                    <InputLabel>Trigger</InputLabel>
                                    <Select value={formData.trigger} label="Trigger" onChange={(e) => setFormData({ ...formData, trigger: e.target.value })}>
                                        {triggers.map((t) => <MenuItem key={t.value} value={t.value}>{t.label}</MenuItem>)}
                                    </Select>
                                </FormControl>
                            </Grid>
                            <Grid size={{ xs: 12, sm: 6 }}>
                                <FormControl fullWidth size="small">
                                    <InputLabel>Action</InputLabel>
                                    <Select value={formData.action} label="Action" onChange={(e) => setFormData({ ...formData, action: e.target.value })}>
                                        {actions.map((a) => <MenuItem key={a.value} value={a.value}>{a.label}</MenuItem>)}
                                    </Select>
                                </FormControl>
                            </Grid>
                            <Grid size={12}>
                                <TextField
                                    fullWidth
                                    label="Conditions (optional)"
                                    size="small"
                                    value={formData.conditions}
                                    onChange={(e) => setFormData({ ...formData, conditions: e.target.value })}
                                />
                            </Grid>
                            <Grid size={12}>
                                <FormControlLabel
                                    control={
                                        <Switch
                                            checked={formData.is_active}
                                            onChange={(e) => setFormData({ ...formData, is_active: e.target.checked })}
                                        />
                                    }
                                    label="Active"
                                />
                            </Grid>
                        </Grid>
                    </DialogContent>
                    <DialogActions>
                        <Button onClick={() => setDialogOpen(false)}>Cancel</Button>
                        <Button type="submit" variant="contained">Save</Button>
                    </DialogActions>
                </form>
            </Dialog>
        </AuthenticatedLayout>
    );
};

export default WorkflowAutomation;
