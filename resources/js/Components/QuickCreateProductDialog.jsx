import React, { useState, useEffect } from 'react';
import {
    Dialog,
    DialogTitle,
    DialogContent,
    DialogActions,
    TextField,
    Button,
    CircularProgress,
    Alert,
    Grid,
    FormControlLabel,
    Checkbox,
} from '@mui/material';
import axios from 'axios';

/**
 * QuickCreateProductDialog
 *
 * Lets a user create a product on the fly from a scanned (or typed) barcode
 * without leaving the current screen. Used on both the Products page and the POS.
 *
 * Props:
 *  - open: boolean
 *  - onClose: () => void
 *  - barcode: string (pre-filled, usually the unknown scanned code)
 *  - endpoint: string (POST url; defaults to '/products/quick-create')
 *  - onSuccess: (product) => void  // POS-ready product object
 */
export default function QuickCreateProductDialog({
    open,
    onClose,
    barcode = '',
    endpoint = '/products/quick-create',
    onSuccess,
}) {
    const [form, setForm] = useState({
        name: '',
        barcode: barcode || '',
        cost: '',
        price: '',
        quantity: '',
        is_stock_managed: true,
    });
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState('');
    const [fieldErrors, setFieldErrors] = useState({});

    // Keep the barcode in sync whenever a new scan opens the dialog.
    useEffect(() => {
        if (open) {
            setForm((prev) => ({ ...prev, barcode: barcode || '' }));
            setError('');
            setFieldErrors({});
        }
    }, [open, barcode]);

    const handleChange = (field) => (e) => {
        const value = field === 'is_stock_managed' ? e.target.checked : e.target.value;
        setForm((prev) => ({ ...prev, [field]: value }));
    };

    const handleSubmit = async (e) => {
        if (e) e.preventDefault();
        setError('');
        setFieldErrors({});

        if (!form.name.trim()) {
            setError('Product name is required.');
            return;
        }
        if (form.cost === '' || form.price === '') {
            setError('Cost and price are required.');
            return;
        }

        setLoading(true);
        try {
            const response = await axios.post(endpoint, {
                name: form.name.trim(),
                barcode: form.barcode.trim() || null,
                cost: parseFloat(form.cost),
                price: parseFloat(form.price),
                quantity: form.quantity === '' ? 0 : parseFloat(form.quantity),
                is_stock_managed: form.is_stock_managed,
            });

            if (response.data.success) {
                onSuccess?.(response.data.product);
                // Reset for the next quick add
                setForm({
                    name: '',
                    barcode: '',
                    cost: '',
                    price: '',
                    quantity: '',
                    is_stock_managed: true,
                });
                onClose?.();
            }
        } catch (err) {
            if (err.response?.data?.errors) {
                setFieldErrors(err.response.data.errors);
                setError('Please fix the highlighted fields.');
            } else if (err.response?.data?.message) {
                setError(err.response.data.message);
            } else {
                setError('Failed to create product. Please try again.');
            }
        } finally {
            setLoading(false);
        }
    };

    const handleClose = () => {
        if (!loading) {
            setError('');
            setFieldErrors({});
            onClose?.();
        }
    };

    return (
        <Dialog
            open={open}
            onClose={handleClose}
            maxWidth="sm"
            fullWidth
            // Prevent the POS scan-focus handler from stealing focus from this dialog.
            data-scan-focus-lock="true"
        >
            <DialogTitle>Quick Create Product</DialogTitle>
            <DialogContent>
                <form onSubmit={handleSubmit}>
                    {error && (
                        <Alert severity="error" sx={{ mb: 2, mt: 1 }}>
                            {error}
                        </Alert>
                    )}
                    <Grid container spacing={2} sx={{ mt: 0.5 }}>
                        <Grid size={12}>
                            <TextField
                                autoFocus
                                label="Product Name"
                                fullWidth
                                required
                                value={form.name}
                                onChange={handleChange('name')}
                                disabled={loading}
                                error={Boolean(fieldErrors.name)}
                                helperText={fieldErrors.name?.[0]}
                            />
                        </Grid>
                        <Grid size={12}>
                            <TextField
                                label="Barcode"
                                fullWidth
                                value={form.barcode}
                                onChange={handleChange('barcode')}
                                disabled={loading}
                                error={Boolean(fieldErrors.barcode)}
                                helperText={fieldErrors.barcode?.[0] || 'Scanned code (editable)'}
                            />
                        </Grid>
                        <Grid size={{ xs: 12, sm: 4 }}>
                            <TextField
                                label="Cost"
                                type="number"
                                fullWidth
                                required
                                value={form.cost}
                                onChange={handleChange('cost')}
                                disabled={loading}
                                error={Boolean(fieldErrors.cost)}
                                helperText={fieldErrors.cost?.[0]}
                                inputProps={{ min: 0, step: '0.01' }}
                            />
                        </Grid>
                        <Grid size={{ xs: 12, sm: 4 }}>
                            <TextField
                                label="Price"
                                type="number"
                                fullWidth
                                required
                                value={form.price}
                                onChange={handleChange('price')}
                                disabled={loading}
                                error={Boolean(fieldErrors.price)}
                                helperText={fieldErrors.price?.[0]}
                                inputProps={{ min: 0, step: '0.01' }}
                            />
                        </Grid>
                        <Grid size={{ xs: 12, sm: 4 }}>
                            <TextField
                                label="Opening Qty"
                                type="number"
                                fullWidth
                                value={form.quantity}
                                onChange={handleChange('quantity')}
                                disabled={loading}
                                inputProps={{ min: 0, step: '1' }}
                            />
                        </Grid>
                        <Grid size={12}>
                            <FormControlLabel
                                control={
                                    <Checkbox
                                        checked={form.is_stock_managed}
                                        onChange={handleChange('is_stock_managed')}
                                        disabled={loading}
                                    />
                                }
                                label="Track stock for this product"
                            />
                        </Grid>
                    </Grid>
                </form>
            </DialogContent>
            <DialogActions>
                <Button onClick={handleClose} disabled={loading}>
                    Cancel
                </Button>
                <Button
                    onClick={handleSubmit}
                    variant="contained"
                    color="success"
                    disabled={loading || !form.name.trim()}
                    startIcon={loading && <CircularProgress size={16} />}
                >
                    {loading ? 'Creating...' : 'Create & Use'}
                </Button>
            </DialogActions>
        </Dialog>
    );
}
