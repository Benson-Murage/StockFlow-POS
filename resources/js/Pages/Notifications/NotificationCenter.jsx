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
    Typography,
    Paper,
    Badge,
    Divider,
    Tooltip,
    Snackbar,
    Alert,
} from "@mui/material";
import RefreshIcon from '@mui/icons-material/Refresh';
import NotificationsActiveIcon from '@mui/icons-material/NotificationsActive';
import MarkunreadIcon from '@mui/icons-material/Markunread';
import ClearAllIcon from '@mui/icons-material/ClearAll';
import dayjs from "dayjs";
import relativeTime from "dayjs/plugin/relativeTime";
import axios from "axios";

dayjs.extend(relativeTime);

const NotificationCenter = ({ notifications }) => {
    const [localNotifications, setLocalNotifications] = useState(notifications || []);
    const [unreadCount, setUnreadCount] = useState(notifications?.length || 0);
    const [snackbar, setSnackbar] = useState({ open: false, message: '' });

    useEffect(() => {
        const interval = setInterval(() => {
            axios.get('/api/notifications/unread-count')
                .then((response) => {
                    setUnreadCount(response.data.count);
                })
                .catch(() => {});
        }, 30000);

        return () => clearInterval(interval);
    }, []);

    const refreshNotifications = () => {
        axios.get('/api/notifications/unread-count')
            .then((response) => {
                setUnreadCount(response.data.count);
                setSnackbar({ open: true, message: 'Notifications refreshed' });
            })
            .catch(() => {
                setSnackbar({ open: true, message: 'Failed to refresh notifications' });
            });
    };

    const getIconForType = (type) => {
        switch (type) {
            case 'sale': return '💰';
            case 'purchase': return '📦';
            case 'payment': return '💳';
            case 'stock': return '📊';
            case 'employee': return '👤';
            default: return '📢';
        }
    };

    const getSubjectLabel = (subjectType) => {
        if (!subjectType) return 'System';
        const parts = subjectType.split('\\');
        return parts[parts.length - 1] || subjectType;
    };

    return (
        <AuthenticatedLayout>
            <Head title="Notifications" />
            <Box sx={{ maxWidth: 900, mx: 'auto', mt: 2 }}>
                <Box display="flex" justifyContent="space-between" alignItems="center" mb={3}>
                    <Box display="flex" alignItems="center" gap={2}>
                        <Badge badgeContent={unreadCount} color="error" max={99}>
                            <NotificationsActiveIcon sx={{ fontSize: 40, color: 'primary.main' }} />
                        </Badge>
                        <Typography variant="h5" fontWeight="bold">
                            Notification Center
                        </Typography>
                    </Box>
                    <Box display="flex" gap={1}>
                        <Button variant="outlined" startIcon={<RefreshIcon />} onClick={refreshNotifications}>
                            REFRESH
                        </Button>
                        <Button variant="outlined" color="error" startIcon={<ClearAllIcon />} onClick={() => { setLocalNotifications([]); setUnreadCount(0); }}>
                            CLEAR ALL
                        </Button>
                    </Box>
                </Box>

                <Paper sx={{ width: '100%' }}>
                    {localNotifications.length === 0 && (
                        <Box sx={{ textAlign: 'center', py: 8 }}>
                            <MarkunreadIcon sx={{ fontSize: 60, color: 'text.disabled', mb: 2 }} />
                            <Typography variant="h6" color="text.secondary">
                                No notifications yet
                            </Typography>
                            <Typography variant="body2" color="text.secondary">
                                Notifications from sales, payments, inventory, and employee events will appear here.
                            </Typography>
                        </Box>
                    )}

                    {localNotifications.map((notification) => (
                        <Paper
                            key={notification.id}
                            variant="outlined"
                            sx={{
                                m: 1,
                                p: 2,
                                display: 'flex',
                                alignItems: 'flex-start',
                                gap: 2,
                                bgcolor: notification.created_at && dayjs(notification.created_at).isAfter(dayjs().subtract(1, 'hour')) ? 'action.hover' : 'background.paper',
                                borderLeft: notification.created_at && dayjs(notification.created_at).isAfter(dayjs().subtract(1, 'hour')) ? '4px solid' : '1px solid',
                                borderColor: notification.created_at && dayjs(notification.created_at).isAfter(dayjs().subtract(1, 'hour')) ? 'primary.main' : 'divider',
                            }}
                        >
                            <Box sx={{ fontSize: '1.5rem', lineHeight: 1 }}>
                                {getIconForType(notification.subject_type?.toLowerCase())}
                            </Box>
                            <Box sx={{ flexGrow: 1 }}>
                                <Box display="flex" justifyContent="space-between" alignItems="center" mb={0.5}>
                                    <Typography variant="subtitle1" fontWeight="bold">
                                        {notification.description}
                                    </Typography>
                                    <Chip
                                        label={getSubjectLabel(notification.subject_type)}
                                        size="small"
                                        variant="outlined"
                                    />
                                </Box>
                                <Typography variant="body2" color="text.secondary">
                                    by {notification.causer_name}
                                </Typography>
                                <Typography variant="caption" color="text.secondary">
                                    {dayjs(notification.created_at).fromNow()}
                                </Typography>
                            </Box>
                        </Paper>
                    ))}
                </Paper>
            </Box>

            <Snackbar
                open={snackbar.open}
                autoHideDuration={2000}
                onClose={() => setSnackbar({ ...snackbar, open: false })}
                anchorOrigin={{ vertical: 'bottom', horizontal: 'right' }}
            >
                <Alert severity="info" sx={{ width: '100%' }}>
                    {snackbar.message}
                </Alert>
            </Snackbar>
        </AuthenticatedLayout>
    );
};

export default NotificationCenter;
