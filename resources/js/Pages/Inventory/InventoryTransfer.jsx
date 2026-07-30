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
} from "@mui/material";
import AddCircleIcon from '@mui/icons-material/AddCircle';
import SwapHorizIcon from '@mui/icons-material/SwapHoriz';
import dayjs from "dayjs";
import Swal from "sweetalert2";
import axios from "axios";
import numeral from "numeral";

import { DataGrid } from "@mui/x/data-grid";
import CustomPagination from "@/Components/CustomPagination";

const columns = [
    { field: 'id', headerName: 'ID', width: 90 },
    { field: 'name', headerName: 'Item Name', width: 250 },
    { field: 'unit_type', headerName: 'Unit', width: 120 },
];

const InventoryTransfer = ({ stores, inventory_items }) => {
    const [selectedItem, setSelectedItem] = useState('');
    const [sourceStore, setSourceStore] = useState('');
    const [destinationStore, setDestinationStore] = useState('');
    const [quantity, setQuantity] = useState('');
    const [reason, setReason] = useState('');
    const [transactionDate, setTransactionDate] = useState(dayjs().format('YYYY-MM-DD'));
    const [submitting, setSubmitting] = useState(false);

    const handleSubmit = (e) => {
        e.preventDefault();

        if (!selectedItem || !sourceStore || !destinationStore || !quantity) {
            Swal.fire('Error', 'Please fill all required fields', 'error');
            return;
        }

        if (sourceStore === destinationStore) {
            Swal.fire('Error', 'Source and destination stores must be different', 'error');
            return;
        }

        setSubmitting(true);
        axios.post('/inventory-transfer', {
            inventory_item_id: selectedItem,
            source_store_id: sourceStore,
            destination_store_id: destinationStore,
            quantity: parseFloat(quantity),
            reason: reason,
            transaction_date: transactionDate,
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
            setSelectedItem('');
            setSourceStore('');
            setDestinationStore('');
            setQuantity('');
            setReason('');
        })
        .catch((error) => {
            const message = error.response?.data?.message || 'Something went wrong';
            Swal.fire('Error!', message, 'error');
        })
        .finally(() => {
            setSubmitting(false);
        });
    };

    return (
        <AuthenticatedLayout>
            <Head title="Stock Transfer" />
            <Grid container spacing={2} sx={{ width: "100%" }} justifyContent={"end"}>
                <Grid size={{ xs: 12 }}>
                    <Box sx={{
                        bgcolor: 'background.paper',
                        p: 3,
                        borderRadius: 1,
                        border: '1px solid',
                        borderColor: 'divider',
                    }}>
                        <Grid container spacing={2} alignItems="center">
                            <Grid size={{ xs: 12, sm: 6, md: 4 }}>
                                <FormControl fullWidth size="small">
                                    <InputLabel>Item</InputLabel>
                                    <Select
                                        value={selectedItem}
                                        label="Item"
                                        onChange={(e) => setSelectedItem(e.target.value)}
                                    >
                                        <MenuItem value="">Select item</MenuItem>
                                        {inventory_items.map((item) => (
                                            <MenuItem key={item.id} value={item.id}>
                                                {item.name} ({item.unit_type})
                                            </MenuItem>
                                        ))}
                                    </Select>
                                </FormControl>
                            </Grid>

                            <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                                <FormControl fullWidth size="small">
                                    <InputLabel>Source Store</InputLabel>
                                    <Select
                                        value={sourceStore}
                                        label="Source Store"
                                        onChange={(e) => setSourceStore(e.target.value)}
                                    >
                                        <MenuItem value="">Select source</MenuItem>
                                        {stores.map((store) => (
                                            <MenuItem key={store.id} value={store.id}>
                                                {store.name}
                                            </MenuItem>
                                        ))}
                                    </Select>
                                </FormControl>
                            </Grid>

                            <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                                <FormControl fullWidth size="small">
                                    <InputLabel>Destination Store</InputLabel>
                                    <Select
                                        value={destinationStore}
                                        label="Destination Store"
                                        onChange={(e) => setDestinationStore(e.target.value)}
                                    >
                                        <MenuItem value="">Select destination</MenuItem>
                                        {stores.map((store) => (
                                            <MenuItem key={store.id} value={store.id}>
                                                {store.name}
                                            </MenuItem>
                                        ))}
                                    </Select>
                                </FormControl>
                            </Grid>

                            <Grid size={{ xs: 12, sm: 6, md: 2 }}>
                                <TextField
                                    label="Quantity"
                                    type="number"
                                    size="small"
                                    fullWidth
                                    value={quantity}
                                    onChange={(e) => setQuantity(e.target.value)}
                                    inputProps={{ min: 0.01, step: 0.01 }}
                                />
                            </Grid>

                            <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                                <TextField
                                    label="Date"
                                    type="date"
                                    size="small"
                                    fullWidth
                                    value={transactionDate}
                                    onChange={(e) => setTransactionDate(e.target.value)}
                                    slotProps={{
                                        inputLabel: { shrink: true },
                                    }}
                                />
                            </Grid>

                            <Grid size={{ xs: 12, md: 9 }}>
                                <TextField
                                    label="Reason"
                                    size="small"
                                    fullWidth
                                    value={reason}
                                    onChange={(e) => setReason(e.target.value)}
                                    placeholder="Optional reason for transfer"
                                />
                            </Grid>

                            <Grid size={{ xs: 12, md: 3 }}>
                                <Button
                                    variant="contained"
                                    color="success"
                                    startIcon={<SwapHorizIcon />}
                                    onClick={handleSubmit}
                                    disabled={submitting}
                                    fullWidth
                                    size="large"
                                >
                                    {submitting ? 'Transferring...' : 'TRANSFER STOCK'}
                                </Button>
                            </Grid>
                        </Grid>
                    </Box>
                </Grid>
            </Grid>
        </AuthenticatedLayout>
    );
};

export default InventoryTransfer;
