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
    Checkbox,
    FormControlLabel,
    Typography,
    Paper,
} from "@mui/material";
import AddCircleIcon from '@mui/icons-material/AddCircle';
import DeleteIcon from '@mui/icons-material/Delete';
import EditIcon from '@mui/icons-material/Edit';
import CheckCircleIcon from '@mui/icons-material/CheckCircle';
import dayjs from "dayjs";
import Swal from "sweetalert2";
import axios from "axios";
import numeral from "numeral";

import { DataGrid } from "@mui/x/data-grid";
import CustomPagination from "@/Components/CustomPagination";

const columns = [
    { field: 'id', headerName: 'ID', width: 70 },
    { field: 'name', headerName: 'Name', width: 200 },
    { field: 'sku', headerName: 'SKU', width: 150 },
    { field: 'current_stock', headerName: 'Current Stock', width: 120 },
    { field: 'selling_price', headerName: 'Price', width: 120 },
    { field: 'collection', headerName: 'Collection', width: 150 },
    { field: 'status', headerName: 'Status', width: 100 },
];

const BulkProductEditor = ({ products, collections }) => {
    const [selectedProducts, setSelectedProducts] = useState([]);
    const [bulkAction, setBulkAction] = useState('');
    const [bulkValue, setBulkValue] = useState('');
    const [collectionId, setCollectionId] = useState('');
    const [searchQuery, setSearchQuery] = useState('');
    const [statusFilter, setStatusFilter] = useState('');
    const [submitting, setSubmitting] = useState(false);

    const filteredProducts = products?.data?.filter((product) => {
        const matchesSearch = !searchQuery ||
            product.name.toLowerCase().includes(searchQuery.toLowerCase()) ||
            product.sku.toLowerCase().includes(searchQuery.toLowerCase());
        const matchesStatus = !statusFilter || product.status === statusFilter;
        return matchesSearch && matchesStatus;
    }) || [];

    const handleSelectionChange = (newSelection) => {
        setSelectedProducts(newSelection);
    };

    const applyBulkAction = async () => {
        if (selectedProducts.length === 0 || !bulkAction) {
            Swal.fire('Error', 'Please select products and an action', 'error');
            return;
        }

        const confirmed = await Swal.fire({
            title: 'Confirm Bulk Update',
            text: `You are about to update ${selectedProducts.length} products. Continue?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, update!'
        });

        if (!confirmed.isConfirmed) return;

        setSubmitting(true);
        const payload = {
            product_ids: selectedProducts,
            action: bulkAction,
            value: bulkValue,
            collection_id: collectionId || null,
        };

        axios.post('/products/bulk-update', payload)
            .then((response) => {
                Swal.fire({
                    title: 'Success!',
                    text: response.data.message,
                    icon: 'success',
                    showConfirmButton: false,
                    timer: 2000,
                    timerProgressBar: true,
                });
                setSelectedProducts([]);
                setBulkAction('');
                setBulkValue('');
                setCollectionId('');
                window.location.reload();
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
            <Head title="Bulk Product Editor" />
            <Grid container spacing={2} sx={{ width: "100%" }} justifyContent={"end"}>
                <Grid size={{ xs: 12, sm: 6, md: 4 }}>
                    <TextField
                        label="Search Products"
                        fullWidth
                        size="small"
                        value={searchQuery}
                        onChange={(e) => setSearchQuery(e.target.value)}
                    />
                </Grid>
                <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                    <TextField
                        label="Status"
                        select
                        fullWidth
                        size="small"
                        value={statusFilter}
                        onChange={(e) => setStatusFilter(e.target.value)}
                    >
                        <MenuItem value="">All</MenuItem>
                        <MenuItem value="active">Active</MenuItem>
                        <MenuItem value="inactive">Inactive</MenuItem>
                    </TextField>
                </Grid>
            </Grid>

            <Box sx={{ mt: 2, p: 2, border: '1px solid', borderColor: 'divider', borderRadius: 1, bgcolor: 'background.paper' }}>
                <Grid container spacing={2} alignItems="center">
                    <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                        <FormControl fullWidth size="small">
                            <InputLabel>Action</InputLabel>
                            <Select
                                value={bulkAction}
                                label="Action"
                                onChange={(e) => setBulkAction(e.target.value)}
                            >
                                <MenuItem value="update_price">Update Price</MenuItem>
                                <MenuItem value="update_cost">Update Cost</MenuItem>
                                <MenuItem value="update_status">Update Status</MenuItem>
                                <MenuItem value="assign_collection">Assign Collection</MenuItem>
                                <MenuItem value="apply_discount">Apply Discount %</MenuItem>
                                <MenuItem value="mark_featured">Mark as Featured</MenuItem>
                            </Select>
                        </FormControl>
                    </Grid>

                    {bulkAction === 'update_price' && (
                        <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                            <TextField
                                label="New Selling Price"
                                type="number"
                                size="small"
                                fullWidth
                                value={bulkValue}
                                onChange={(e) => setBulkValue(e.target.value)}
                            />
                        </Grid>
                    )}

                    {bulkAction === 'update_cost' && (
                        <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                            <TextField
                                label="New Cost Price"
                                type="number"
                                size="small"
                                fullWidth
                                value={bulkValue}
                                onChange={(e) => setBulkValue(e.target.value)}
                            />
                        </Grid>
                    )}

                    {bulkAction === 'update_status' && (
                        <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                            <TextField
                                label="New Status"
                                select
                                size="small"
                                fullWidth
                                value={bulkValue}
                                onChange={(e) => setBulkValue(e.target.value)}
                            >
                                <MenuItem value="active">Active</MenuItem>
                                <MenuItem value="inactive">Inactive</MenuItem>
                            </TextField>
                        </Grid>
                    )}

                    {bulkAction === 'assign_collection' && (
                        <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                            <FormControl fullWidth size="small">
                                <InputLabel>Collection</InputLabel>
                                <Select
                                    value={collectionId}
                                    label="Collection"
                                    onChange={(e) => setCollectionId(e.target.value)}
                                >
                                    {collections?.data?.map((col) => (
                                        <MenuItem key={col.id} value={col.id}>{col.name}</MenuItem>
                                    ))}
                                </Select>
                            </FormControl>
                        </Grid>
                    )}

                    {bulkAction === 'apply_discount' && (
                        <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                            <TextField
                                label="Discount %"
                                type="number"
                                size="small"
                                fullWidth
                                value={bulkValue}
                                onChange={(e) => setBulkValue(e.target.value)}
                                inputProps={{ min: 0, max: 100 }}
                            />
                        </Grid>
                    )}

                    <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                        <Button
                            variant="contained"
                            color="success"
                            startIcon={<CheckCircleIcon />}
                            onClick={applyBulkAction}
                            disabled={submitting || selectedProducts.length === 0}
                            fullWidth
                        >
                            {submitting ? 'Applying...' : `APPLY (${selectedProducts.length})`}
                        </Button>
                    </Grid>
                </Grid>
            </Box>

            <Box className="py-6 w-full" sx={{ display: "grid", gridTemplateColumns: "1fr", height: "calc(100vh - 250px)", }}>
                <DataGrid
                    rows={filteredProducts}
                    columns={columns}
                    getRowId={(row) => row.id}
                    checkboxSelection
                    rowSelectionModel={selectedProducts}
                    onRowSelectionModelChange={handleSelectionChange}
                    hideFooter
                />
            </Box>
            {products && (
                <Grid size={12} container justifyContent={"end"}>
                    <CustomPagination
                        refreshTable={() => {}}
                        setSearchTerms={() => {}}
                        searchTerms={{}}
                        data={products}
                    />
                </Grid>
            )}
        </AuthenticatedLayout>
    );
};

export default BulkProductEditor;
