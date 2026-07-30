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
    Typography,
    Paper,
    Table,
    TableBody,
    TableCell,
    TableContainer,
    TableHead,
    TableRow,
    Checkbox,
    Snackbar,
    Alert,
} from "@mui/material";
import AddCircleIcon from '@mui/icons-material/AddCircle';
import DeleteIcon from '@mui/icons-material/Delete';
import ContentCopyIcon from '@mui/icons-material/ContentCopy';
import CheckCircleIcon from '@mui/icons-material/CheckCircle';
import Swal from "sweetalert2";

const allPermissions = [
    'pos', 'products', 'inventory', 'sales', 'customers', 'vendors',
    'charges', 'collections', 'expenses', 'quotations', 'reloads',
    'cheques', 'sold-items', 'purchases', 'payments', 'stores',
    'employees', 'payroll', 'media', 'settings', 'dashboard',
];

const VisualPermissionBuilder = ({ roles, permissions }) => {
    const [matrix, setMatrix] = useState([]);
    const [snackbar, setSnackbar] = useState({ open: false, message: '', severity: 'success' });

    useEffect(() => {
        if (roles && permissions) {
            const built = roles.map((role) => {
                const rolePermissions = role.permissions?.map(p => p.name) || [];
                const matrixRow = {};
                allPermissions.forEach(perm => {
                    matrixRow[perm] = rolePermissions.includes(perm);
                });
                return {
                    id: role.id,
                    name: role.name,
                    permissions: matrixRow,
                };
            });
            setMatrix(built);
        }
    }, [roles, permissions]);

    const togglePermission = (roleId, permission) => {
        setMatrix(prev => prev.map(row => {
            if (row.id !== roleId) return row;
            const updated = { ...row, permissions: { ...row.permissions, [permission]: !row.permissions[permission] } };
            return updated;
        }));
    };

    const saveRole = async (role) => {
        const activePermissions = allPermissions.filter(perm => role.permissions[perm]);
        try {
            const endpoint = role.id ? `/user/${role.id}/role` : '/user/role';
            const payload = { user_role: role.name, permissions: activePermissions };
            await router.post(endpoint, payload, {
                onSuccess: () => {
                    setSnackbar({ open: true, message: `Role "${role.name}" permissions updated`, severity: 'success' });
                },
                onError: (errors) => {
                    Swal.fire('Error', JSON.stringify(errors), 'error');
                },
            });
        } catch (error) {
            Swal.fire('Error', 'Failed to save permissions', 'error');
        }
    };

    const copyPermissions = (fromRoleId, toRoleId) => {
        const fromRole = matrix.find(r => r.id === fromRoleId);
        const toRole = matrix.find(r => r.id === toRoleId);
        if (!fromRole || !toRole) return;

        Swal.fire({
            title: `Copy permissions from "${fromRole.name}" to "${toRole.name}"?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, copy',
        }).then((result) => {
            if (result.isConfirmed) {
                setMatrix(prev => prev.map(row => {
                    if (row.id !== toRoleId) return row;
                    return { ...row, permissions: { ...fromRole.permissions } };
                }));
                saveRole({ ...toRole, permissions: fromRole.permissions });
            }
        });
    };

    const createNewRole = async () => {
        const { value: roleName } = await Swal.fire({
            title: 'Create New Role',
            input: 'text',
            inputLabel: 'Role Name',
            inputPlaceholder: 'e.g. manager, cashier',
            showCancelButton: true,
            confirmButtonText: 'Create',
        });

        if (roleName) {
            const emptyPermissions = {};
            allPermissions.forEach(perm => emptyPermissions[perm] = false);

            setMatrix(prev => [...prev, {
                id: Date.now(),
                name: roleName,
                permissions: emptyPermissions,
            }]);

            saveRole({ id: null, name: roleName, permissions: emptyPermissions });
        }
    };

    return (
        <AuthenticatedLayout>
            <Head title="Permission Builder" />
            <Box sx={{ maxWidth: 1600, mx: 'auto', mt: 2 }}>
                <Box display="flex" justifyContent="space-between" alignItems="center" mb={3}>
                    <Typography variant="h5" fontWeight="bold">
                        Visual Permission Builder
                    </Typography>
                    <Button variant="contained" startIcon={<AddCircleIcon />} onClick={createNewRole}>
                        NEW ROLE
                    </Button>
                </Box>

                <TableContainer component={Paper} sx={{ maxHeight: 600, overflow: 'auto' }}>
                    <Table stickyHeader>
                        <TableHead>
                            <TableRow>
                                <TableCell sx={{ fontWeight: 'bold', width: 150 }}>Role / Permission</TableCell>
                                {allPermissions.map((perm) => (
                                    <TableCell key={perm} align="center" sx={{ fontWeight: 'bold', minWidth: 100 }}>
                                        {perm}
                                    </TableCell>
                                ))}
                                <TableCell sx={{ fontWeight: 'bold', width: 120 }}>Actions</TableCell>
                            </TableRow>
                        </TableHead>
                        <TableBody>
                            {matrix.map((role) => (
                                <TableRow key={role.id} hover>
                                    <TableCell sx={{ fontWeight: 'bold' }}>{role.name}</TableCell>
                                    {allPermissions.map((perm) => (
                                        <TableCell key={perm} align="center">
                                            <Checkbox
                                                checked={!!role.permissions[perm]}
                                                onChange={() => togglePermission(role.id, perm)}
                                                color="primary"
                                                size="small"
                                            />
                                        </TableCell>
                                    ))}
                                    <TableCell>
                                        <Box display="flex" gap={0.5}>
                                            <IconButton size="small" color="primary" title="Save role permissions" onClick={() => saveRole(role)}>
                                                <CheckCircleIcon fontSize="small" />
                                            </IconButton>
                                            {matrix.length > 1 && (
                                                <Select
                                                    size="small"
                                                    value=""
                                                    displayEmpty
                                                    onChange={(e) => {
                                                        if (e.target.value) copyPermissions(role.id, parseInt(e.target.value));
                                                    }}
                                                    sx={{ minWidth: 120 }}
                                                >
                                                    <MenuItem value="" disabled>Copy to...</MenuItem>
                                                    {matrix.filter(r => r.id !== role.id).map(r => (
                                                        <MenuItem key={r.id} value={r.id}>{r.name}</MenuItem>
                                                    ))}
                                                </Select>
                                            )}
                                        </Box>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </TableContainer>

                <Snackbar
                    open={snackbar.open}
                    autoHideDuration={3000}
                    onClose={() => setSnackbar({ ...snackbar, open: false })}
                    anchorOrigin={{ vertical: 'bottom', horizontal: 'right' }}
                >
                    <Alert severity={snackbar.severity} sx={{ width: '100%' }}>
                        {snackbar.message}
                    </Alert>
                </Snackbar>
            </Box>
        </AuthenticatedLayout>
    );
};

export default VisualPermissionBuilder;
