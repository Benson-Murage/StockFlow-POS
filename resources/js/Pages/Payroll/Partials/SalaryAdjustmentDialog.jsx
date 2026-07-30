import * as React from "react";
import { useState, useEffect } from "react";
import Grid from "@mui/material/Grid";
import {
    Button,
    Dialog,
    DialogTitle,
    DialogContent,
    DialogActions,
    TextField,
    MenuItem,
    FormControl,
    InputLabel,
    Select,
    IconButton,
    Typography,
    Box,
    Chip,
} from "@mui/material";
import AddIcon from "@mui/icons-material/Add";
import DeleteIcon from "@mui/icons-material/Delete";
import EditIcon from "@mui/icons-material/Edit";
import dayjs from "dayjs";
import Swal from "sweetalert2";
import axios from "axios";
import numeral from "numeral";

const SalaryAdjustmentDialog = ({ open, setOpen, salaryRecord, onSuccess }) => {
    const [adjustments, setAdjustments] = useState([]);
    const [formOpen, setFormOpen] = useState(false);
    const [editingId, setEditingId] = useState(null);
    const [type, setType] = useState('bonus');
    const [amount, setAmount] = useState('');
    const [reason, setReason] = useState('');
    const [notes, setNotes] = useState('');
    const [submitting, setSubmitting] = useState(false);

    useEffect(() => {
        if (open && salaryRecord) {
            loadAdjustments();
        }
    }, [open, salaryRecord]);

    const loadAdjustments = () => {
        if (!salaryRecord) return;
        axios.get(`/salary-records/${salaryRecord.id}/adjustments`)
            .then((response) => {
                setAdjustments(response.data.data.data || []);
            })
            .catch(() => {
                setAdjustments([]);
            });
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        if (!type || !amount) {
            Swal.fire('Error', 'Type and amount are required', 'error');
            return;
        }

        setSubmitting(true);
        const payload = {
            type,
            amount: parseFloat(amount),
            reason: reason || null,
            notes: notes || null,
        };

        if (editingId) {
            axios.put(`/salary-adjustments/${editingId}`, payload)
                .then((response) => {
                    Swal.fire('Success!', response.data.message, 'success');
                    resetForm();
                    loadAdjustments();
                    if (onSuccess) onSuccess();
                })
                .catch((error) => {
                    const message = error.response?.data?.error || 'Something went wrong';
                    Swal.fire('Error!', message, 'error');
                })
                .finally(() => setSubmitting(false));
        } else {
            axios.post(`/salary-records/${salaryRecord.id}/adjustments`, payload)
                .then((response) => {
                    Swal.fire('Success!', response.data.message, 'success');
                    resetForm();
                    loadAdjustments();
                    if (onSuccess) onSuccess();
                })
                .catch((error) => {
                    const message = error.response?.data?.error || 'Something went wrong';
                    Swal.fire('Error!', message, 'error');
                })
                .finally(() => setSubmitting(false));
        }
    };

    const handleEdit = (adj) => {
        setEditingId(adj.id);
        setType(adj.type);
        setAmount(adj.amount.toString());
        setReason(adj.reason || '');
        setNotes(adj.notes || '');
        setFormOpen(true);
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
                axios.delete(`/salary-adjustments/${id}`)
                    .then((response) => {
                        Swal.fire('Deleted!', response.data.message, 'success');
                        loadAdjustments();
                        if (onSuccess) onSuccess();
                    })
                    .catch((error) => {
                        Swal.fire('Error!', 'Something went wrong', 'error');
                    });
            }
        });
    };

    const resetForm = () => {
        setType('bonus');
        setAmount('');
        setReason('');
        setNotes('');
        setEditingId(null);
        setFormOpen(false);
    };

    const getTypeColor = (type) => {
        switch (type) {
            case 'bonus': return 'success';
            case 'deduction': return 'error';
            case 'penalty': return 'error';
            case 'reimbursement': return 'info';
            default: return 'default';
        }
    };

    return (
        <Dialog open={open} onClose={() => { setOpen(false); resetForm(); }} maxWidth="md" fullWidth>
            <DialogTitle>
                <Box display="flex" justifyContent="space-between" alignItems="center">
                    <Typography variant="h6">
                        Salary Adjustments - {salaryRecord?.employee_name || '#' + salaryRecord?.id}
                    </Typography>
                    <Button
                        variant="contained"
                        size="small"
                        startIcon={<AddIcon />}
                        onClick={() => { resetForm(); setFormOpen(true); }}
                    >
                        ADD ADJUSTMENT
                    </Button>
                </Box>
            </DialogTitle>
            <DialogContent>
                {formOpen && (
                    <Box component="form" onSubmit={handleSubmit} sx={{ mb: 2, p: 2, border: '1px solid', borderColor: 'divider', borderRadius: 1 }}>
                        <Grid container spacing={2}>
                            <Grid size={{ xs: 12, sm: 6 }}>
                                <FormControl fullWidth size="small">
                                    <InputLabel>Type</InputLabel>
                                    <Select value={type} label="Type" onChange={(e) => setType(e.target.value)}>
                                        <MenuItem value="bonus">Bonus</MenuItem>
                                        <MenuItem value="deduction">Deduction</MenuItem>
                                        <MenuItem value="penalty">Penalty</MenuItem>
                                        <MenuItem value="reimbursement">Reimbursement</MenuItem>
                                        <MenuItem value="adjustment">Adjustment</MenuItem>
                                    </Select>
                                </FormControl>
                            </Grid>
                            <Grid size={{ xs: 12, sm: 6 }}>
                                <TextField
                                    label="Amount"
                                    type="number"
                                    size="small"
                                    fullWidth
                                    value={amount}
                                    onChange={(e) => setAmount(e.target.value)}
                                    inputProps={{ min: 0.01, step: 0.01 }}
                                />
                            </Grid>
                            <Grid size={{ xs: 12, sm: 6 }}>
                                <TextField
                                    label="Reason"
                                    size="small"
                                    fullWidth
                                    value={reason}
                                    onChange={(e) => setReason(e.target.value)}
                                />
                            </Grid>
                            <Grid size={{ xs: 12, sm: 6 }}>
                                <TextField
                                    label="Notes"
                                    size="small"
                                    fullWidth
                                    value={notes}
                                    onChange={(e) => setNotes(e.target.value)}
                                />
                            </Grid>
                            <Grid size={{ xs: 12 }} sx={{ display: 'flex', gap: 1, justifyContent: 'flex-end' }}>
                                <Button onClick={() => { resetForm(); }}>Cancel</Button>
                                <Button type="submit" variant="contained" disabled={submitting}>
                                    {submitting ? 'Saving...' : (editingId ? 'Update' : 'Save')}
                                </Button>
                            </Grid>
                        </Grid>
                    </Box>
                )}

                <Box sx={{ display: 'flex', flexDirection: 'column', gap: 1, maxHeight: 400, overflow: 'auto' }}>
                    {adjustments.length === 0 && (
                        <Typography variant="body2" color="text.secondary" sx={{ textAlign: 'center', py: 4 }}>
                            No adjustments yet
                        </Typography>
                    )}
                    {adjustments.map((adj) => (
                        <Box key={adj.id} sx={{
                            p: 1.5,
                            border: '1px solid',
                            borderColor: 'divider',
                            borderRadius: 1,
                            display: 'flex',
                            justifyContent: 'space-between',
                            alignItems: 'center',
                        }}>
                            <Box>
                                <Box display="flex" alignItems="center" gap={1} mb={0.5}>
                                    <Chip label={adj.type} size="small" color={getTypeColor(adj.type)} />
                                    <Typography variant="subtitle2" fontWeight="bold">
                                        {numeral(adj.amount).format('0,0.00')}
                                    </Typography>
                                </Box>
                                {adj.reason && (
                                    <Typography variant="body2" color="text.secondary">{adj.reason}</Typography>
                                )}
                                {adj.notes && (
                                    <Typography variant="caption" color="text.secondary">{adj.notes}</Typography>
                                )}
                                <Typography variant="caption" color="text.secondary" display="block">
                                    {dayjs(adj.created_at).format('YYYY-MM-DD HH:mm')}
                                </Typography>
                            </Box>
                            <Box>
                                <IconButton size="small" color="primary" onClick={() => handleEdit(adj)}>
                                    <EditIcon fontSize="small" />
                                </IconButton>
                                <IconButton size="small" color="error" onClick={() => handleDelete(adj.id)}>
                                    <DeleteIcon fontSize="small" />
                                </IconButton>
                            </Box>
                        </Box>
                    ))}
                </Box>
            </DialogContent>
            <DialogActions>
                <Button onClick={() => { setOpen(false); resetForm(); }}>Close</Button>
            </DialogActions>
        </Dialog>
    );
};

export default SalaryAdjustmentDialog;
