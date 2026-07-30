import * as React from "react";
import { useState, useEffect } from "react";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout";
import { Head, router } from "@inertiajs/react";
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
    Dialog,
    DialogTitle,
    DialogContent,
    DialogActions,
    Typography,
} from "@mui/material";
import ArrowBackIcon from '@mui/icons-material/ArrowBack';
import AddCircleIcon from '@mui/icons-material/AddCircle';
import StarIcon from '@mui/icons-material/Star';
import dayjs from "dayjs";
import Swal from "sweetalert2";
import axios from "axios";
import numeral from "numeral";
import { DataGrid } from "@mui/x/data-grid";
import CustomPagination from "@/Components/CustomPagination";

const columns = [
    { field: 'id', headerName: 'ID', width: 70 },
    { field: 'type', headerName: 'Type', width: 120 },
    { field: 'points', headerName: 'Points', width: 100 },
    { field: 'value', headerName: 'Value', width: 120, renderCell: (params) => params.value ? numeral(params.value).format('0,0.00') : '-' },
    { field: 'reference_type', headerName: 'Reference', width: 150 },
    { field: 'notes', headerName: 'Notes', width: 200 },
    { field: 'created_at', headerName: 'Date', width: 150, renderCell: (params) => dayjs(params.value).format('YYYY-MM-DD HH:mm') },
];

const LoyaltyPoints = ({ contact, points, stores }) => {
    const [open, setOpen] = useState(false);
    const [type, setType] = useState('earn');
    const [pointsValue, setPointsValue] = useState('');
    const [referenceType, setReferenceType] = useState('');
    const [referenceId, setReferenceId] = useState('');
    const [notes, setNotes] = useState('');
    const [value, setValue] = useState('');
    const [storeId, setStoreId] = useState('');
    const [submitting, setSubmitting] = useState(false);

    useEffect(() => {
        if (points) {
            points.data.forEach((pt) => {
                if (!pt.creator) pt.creator = { name: 'System' };
                if (!pt.store) pt.store = { name: '-' };
            });
        }
    }, [points]);

    const handleSubmit = (e) => {
        e.preventDefault();
        if (!type || !pointsValue) {
            Swal.fire('Error', 'Type and points are required', 'error');
            return;
        }

        setSubmitting(true);
        axios.post(`/contact/${contact.id}/loyalty-points`, {
            type,
            points: parseInt(pointsValue),
            reference_type: referenceType || null,
            reference_id: referenceId || null,
            notes: notes || null,
            value: value || null,
            store_id: storeId || null,
        })
        .then((response) => {
            Swal.fire({
                title: 'Success!',
                text: response.data.message,
                icon: 'success',
                showConfirmButton: false,
                timer: 2000,
                timerProgressBar: true,
            });
            setOpen(false);
            setType('earn');
            setPointsValue('');
            setReferenceType('');
            setReferenceId('');
            setNotes('');
            setValue('');
            router.reload({ only: ['points'] });
        })
        .catch((error) => {
            const message = error.response?.data?.message || 'Something went wrong';
            Swal.fire('Error!', message, 'error');
        })
        .finally(() => {
            setSubmitting(false);
        });
    };

    const handleBack = () => {
        router.visit('/customers');
    };

    return (
        <AuthenticatedLayout>
            <Head title={`Loyalty Points - ${contact.name}`} />
            <Box sx={{ display: 'flex', alignItems: 'center', gap: 2, width: "100%", mt: "1rem" }} justifyContent={"space-between"}>
                <IconButton onClick={handleBack} size="large" aria-label="Back to customers">
                    <ArrowBackIcon />
                </IconButton>
            </Box>
            <Grid container spacing={2} sx={{ width: "100%" }} justifyContent={"end"}>
                <Grid size={{ xs: 12, sm: 6, md: 4 }}>
                    <Box sx={{
                        bgcolor: 'background.paper',
                        p: 3,
                        borderRadius: 1,
                        border: '1px solid',
                        borderColor: 'divider',
                        display: 'flex',
                        alignItems: 'center',
                        gap: 2,
                    }}>
                        <StarIcon sx={{ fontSize: 40, color: 'gold' }} />
                        <Box>
                            <Typography variant="h4" component="div" fontWeight="bold">
                                {numeral(contact.loyalty_points).format('0,0')}
                            </Typography>
                            <Typography variant="body2" color="text.secondary">
                                Loyalty Points
                            </Typography>
                        </Box>
                        <Button
                            variant="contained"
                            startIcon={<AddCircleIcon />}
                            onClick={() => setOpen(true)}
                            sx={{ ml: 'auto' }}
                        >
                            ADJUST POINTS
                        </Button>
                    </Box>
                </Grid>
            </Grid>

            <Box className="py-6 w-full" sx={{ display: "grid", gridTemplateColumns: "1fr", height: "calc(100vh - 200px)", }}>
                <DataGrid
                    rows={points?.data || []}
                    columns={columns}
                    getRowId={(row) => row.id}
                    hideFooter
                />
            </Box>
            {points && points.data.length > 0 && (
                <Grid size={12} container justifyContent={"end"}>
                    <CustomPagination
                        data={points}
                        setSearchTerms={() => {}}
                        searchTerms={{}}
                        refreshTable={() => {}}
                    />
                </Grid>
            )}

            <Dialog open={open} onClose={() => setOpen(false)} maxWidth="sm" fullWidth>
                <DialogTitle>Adjust Loyalty Points</DialogTitle>
                <form onSubmit={handleSubmit}>
                    <DialogContent>
                        <Grid container spacing={2} sx={{ mt: 0.5 }}>
                            <Grid size={{ xs: 12 }}>
                                <FormControl fullWidth size="small">
                                    <InputLabel>Type</InputLabel>
                                    <Select
                                        value={type}
                                        label="Type"
                                        onChange={(e) => setType(e.target.value)}
                                    >
                                        <MenuItem value="earn">Earn</MenuItem>
                                        <MenuItem value="redeem">Redeem</MenuItem>
                                        <MenuItem value="bonus">Bonus</MenuItem>
                                        <MenuItem value="penalty">Penalty</MenuItem>
                                        <MenuItem value="adjust">Adjustment</MenuItem>
                                    </Select>
                                </FormControl>
                            </Grid>

                            <Grid size={{ xs: 12 }}>
                                <TextField
                                    label="Points"
                                    type="number"
                                    size="small"
                                    fullWidth
                                    value={pointsValue}
                                    onChange={(e) => setPointsValue(e.target.value)}
                                    inputProps={{ min: 1 }}
                                />
                            </Grid>

                            <Grid size={{ xs: 12 }}>
                                <TextField
                                    label="Reference Type (optional)"
                                    size="small"
                                    fullWidth
                                    value={referenceType}
                                    onChange={(e) => setReferenceType(e.target.value)}
                                    placeholder="e.g. sale, manual, event"
                                />
                            </Grid>

                            <Grid size={{ xs: 12 }}>
                                <TextField
                                    label="Reference ID (optional)"
                                    type="number"
                                    size="small"
                                    fullWidth
                                    value={referenceId}
                                    onChange={(e) => setReferenceId(e.target.value)}
                                />
                            </Grid>

                            <Grid size={{ xs: 12 }}>
                                <TextField
                                    label="Associated Value (optional)"
                                    type="number"
                                    size="small"
                                    fullWidth
                                    value={value}
                                    onChange={(e) => setValue(e.target.value)}
                                />
                            </Grid>

                            <Grid size={{ xs: 12 }}>
                                <FormControl fullWidth size="small">
                                    <InputLabel>Store (optional)</InputLabel>
                                    <Select
                                        value={storeId}
                                        label="Store (optional)"
                                        onChange={(e) => setStoreId(e.target.value)}
                                    >
                                        <MenuItem value="">None</MenuItem>
                                        {stores?.map((store) => (
                                            <MenuItem key={store.id} value={store.id}>
                                                {store.name}
                                            </MenuItem>
                                        ))}
                                    </Select>
                                </FormControl>
                            </Grid>

                            <Grid size={{ xs: 12 }}>
                                <TextField
                                    label="Notes"
                                    size="small"
                                    fullWidth
                                    multiline
                                    rows={2}
                                    value={notes}
                                    onChange={(e) => setNotes(e.target.value)}
                                />
                            </Grid>
                        </Grid>
                    </DialogContent>
                    <DialogActions>
                        <Button onClick={() => setOpen(false)}>Cancel</Button>
                        <Button type="submit" variant="contained" disabled={submitting}>
                            {submitting ? 'Saving...' : 'Save'}
                        </Button>
                    </DialogActions>
                </form>
            </Dialog>
        </AuthenticatedLayout>
    );
};

export default LoyaltyPoints;
