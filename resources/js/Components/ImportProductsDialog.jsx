import React, { useState, useRef } from 'react';
import {
    Dialog,
    DialogTitle,
    DialogContent,
    DialogActions,
    Button,
    CircularProgress,
    Alert,
    Box,
    Typography,
    Link,
    List,
    ListItem,
    ListItemText,
} from '@mui/material';
import UploadFileIcon from '@mui/icons-material/UploadFile';
import DownloadIcon from '@mui/icons-material/Download';
import axios from 'axios';

/**
 * ImportProductsDialog
 *
 * Upload a CSV of products. Existing products (matched by barcode) are updated,
 * new ones created. Shows a per-row error report when some rows fail.
 *
 * Props:
 *  - open, onClose
 *  - onImported: () => void  (called after a successful import so the caller can refresh)
 */
export default function ImportProductsDialog({ open, onClose, onImported }) {
    const [file, setFile] = useState(null);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState('');
    const [result, setResult] = useState(null);
    const inputRef = useRef(null);

    const reset = () => {
        setFile(null);
        setError('');
        setResult(null);
        if (inputRef.current) inputRef.current.value = '';
    };

    const handleClose = () => {
        if (!loading) {
            reset();
            onClose?.();
        }
    };

    const handleFileChange = (e) => {
        setError('');
        setResult(null);
        setFile(e.target.files?.[0] || null);
    };

    const handleUpload = async () => {
        if (!file) {
            setError('Please choose a CSV file first.');
            return;
        }
        setLoading(true);
        setError('');
        setResult(null);

        const formData = new FormData();
        formData.append('csv_file', file);

        try {
            const response = await axios.post('/products/import', formData, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            setResult(response.data);
            if (response.data.success && (response.data.created || response.data.updated)) {
                onImported?.();
            }
        } catch (err) {
            setError(err.response?.data?.message || 'Import failed. Please check the file and try again.');
        } finally {
            setLoading(false);
        }
    };

    return (
        <Dialog open={open} onClose={handleClose} maxWidth="sm" fullWidth>
            <DialogTitle>Import Products from CSV</DialogTitle>
            <DialogContent dividers>
                {error && (
                    <Alert severity="error" sx={{ mb: 2 }}>
                        {error}
                    </Alert>
                )}

                {result && (
                    <Alert severity={result.failed > 0 ? 'warning' : 'success'} sx={{ mb: 2 }}>
                        {result.message}
                    </Alert>
                )}

                {result?.errors?.length > 0 && (
                    <Box sx={{ mb: 2, maxHeight: 180, overflow: 'auto', border: '1px solid #eee', borderRadius: 1 }}>
                        <List dense>
                            {result.errors.map((e, i) => (
                                <ListItem key={i}>
                                    <ListItemText primary={`Row ${e.row}: ${e.error}`} />
                                </ListItem>
                            ))}
                        </List>
                    </Box>
                )}

                <Typography variant="body2" sx={{ mb: 2 }}>
                    Upload a CSV with columns: <strong>name, barcode, sku, category, cost, price, quantity,
                    alert_quantity, unit, is_stock_managed</strong>. Existing products (matched by barcode) are
                    updated; new ones are created. Stock is added to your active store.
                </Typography>

                <Button
                    component={Link}
                    href="/products/import/template"
                    startIcon={<DownloadIcon />}
                    size="small"
                    sx={{ mb: 2 }}
                >
                    Download template
                </Button>

                <Box
                    sx={{
                        border: '2px dashed #bbb',
                        borderRadius: 2,
                        p: 3,
                        textAlign: 'center',
                        cursor: 'pointer',
                        '&:hover': { borderColor: 'primary.main' },
                    }}
                    onClick={() => inputRef.current?.click()}
                >
                    <UploadFileIcon color="action" sx={{ fontSize: 40 }} />
                    <Typography>{file ? file.name : 'Click to choose a CSV file'}</Typography>
                    <input
                        ref={inputRef}
                        type="file"
                        accept=".csv,text/csv"
                        hidden
                        onChange={handleFileChange}
                    />
                </Box>
            </DialogContent>
            <DialogActions>
                <Button onClick={handleClose} disabled={loading}>
                    {result ? 'Close' : 'Cancel'}
                </Button>
                <Button
                    onClick={handleUpload}
                    variant="contained"
                    color="success"
                    disabled={loading || !file}
                    startIcon={loading ? <CircularProgress size={16} /> : <UploadFileIcon />}
                >
                    {loading ? 'Importing...' : 'Import'}
                </Button>
            </DialogActions>
        </Dialog>
    );
}
