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
    Tabs,
    Tab,
    Divider,
} from "@mui/material";
import AddCircleIcon from '@mui/icons-material/AddCircle';
import DeleteIcon from '@mui/icons-material/Delete';
import SaveIcon from '@mui/icons-material/Save';
import SendIcon from '@mui/icons-material/Send';
import PreviewIcon from '@mui/icons-material/Visibility';
import CloseIcon from '@mui/icons-material/Close';
import Swal from "sweetalert2";
import axios from "axios";

const templateCategories = [
    { id: 'order_confirmation', name: 'Order Confirmation', subject: 'Your order has been confirmed' },
    { id: 'payment_receipt', name: 'Payment Receipt', subject: 'Payment receipt for your order' },
    { id: 'low_stock_alert', name: 'Low Stock Alert', subject: 'Stock level alert' },
    { id: 'promotional', name: 'Promotional Campaign', subject: 'Special offer just for you' },
    { id: 'welcome', name: 'Welcome Email', subject: 'Welcome to our store!' },
];

const templateVariables = [
    '{{customer_name}}', '{{order_number}}', '{{order_total}}', '{{store_name}}',
    '{{store_address}}', '{{store_phone}}', '{{customer_email}}', '{{payment_method}}',
    '{{sale_date}}', '{{due_date}}', '{{items_list}}', '{{shipping_address}}',
];

const EmailTemplateDesigner = () => {
    const [activeTab, setActiveTab] = useState('order_confirmation');
    const [subject, setSubject] = useState('');
    const [content, setContent] = useState('');
    const [templates, setTemplates] = useState({});
    const [saving, setSaving] = useState(false);
    const [showVariables, setShowVariables] = useState(true);

    useEffect(() => {
        const saved = localStorage.getItem('email_templates');
        if (saved) {
            try {
                setTemplates(JSON.parse(saved));
            } catch {}
        }
    }, []);

    useEffect(() => {
        if (templates[activeTab]) {
            setSubject(templates[activeTab].subject || '');
            setContent(templates[activeTab].content || '');
        } else {
            const template = templateCategories.find(t => t.id === activeTab);
            setSubject(template?.subject || '');
            setContent('');
        }
    }, [activeTab, templates]);

    const saveTemplate = async () => {
        setSaving(true);
        try {
            const updatedTemplates = {
                ...templates,
                [activeTab]: { subject, content, updated_at: new Date().toISOString() }
            };
            setTemplates(updatedTemplates);
            localStorage.setItem('email_templates', JSON.stringify(updatedTemplates));
            await axios.post('/settings/save-template', {
                template_name: `email_template_${activeTab}`,
                template: JSON.stringify(updatedTemplates[activeTab]),
            });
            Swal.fire('Success!', 'Template saved successfully', 'success');
        } catch (error) {
            Swal.fire('Error', 'Failed to save template', 'error');
        } finally {
            setSaving(false);
        }
    };

    const sendTestEmail = async () => {
        try {
            await axios.post('/test-mail', { test_mail: 'test@example.com', template: activeTab });
            Swal.fire('Success!', 'Test email sent', 'success');
        } catch {
            Swal.fire('Error', 'Failed to send test email', 'error');
        }
    };

    const insertVariable = (variable) => {
        setContent(content + ' ' + variable);
    };

    return (
        <AuthenticatedLayout>
            <Head title="Email Template Designer" />
            <Box sx={{ maxWidth: 1400, mx: 'auto', mt: 2 }}>
                <Box display="flex" justifyContent="space-between" alignItems="center" mb={2}>
                    <Typography variant="h5" fontWeight="bold">Email Template Designer</Typography>
                    <Box display="flex" gap={1}>
                        <Button variant="outlined" startIcon={<PreviewIcon />} onClick={() => setShowVariables(!showVariables)}>
                            {showVariables ? 'HIDE VARIABLES' : 'SHOW VARIABLES'}
                        </Button>
                        <Button variant="outlined" startIcon={<SendIcon />} onClick={sendTestEmail}>
                            SEND TEST
                        </Button>
                        <Button variant="contained" startIcon={<SaveIcon />} onClick={saveTemplate} disabled={saving}>
                            {saving ? 'Saving...' : 'SAVE'}
                        </Button>
                    </Box>
                </Box>

                <Grid container spacing={2}>
                    <Grid size={{ xs: 12, md: showVariables ? 10 : 12 }}>
                        <Paper sx={{ p: 2 }}>
                            <Tabs value={activeTab} onChange={(e, v) => setActiveTab(v)} variant="scrollable">
                                {templateCategories.map((cat) => (
                                    <Tab key={cat.id} label={cat.name} value={cat.id} />
                                ))}
                            </Tabs>
                            <Divider sx={{ my: 2 }} />
                            <Grid container spacing={2}>
                                <Grid size={12}>
                                    <TextField
                                        fullWidth
                                        label="Subject Line"
                                        size="small"
                                        value={subject}
                                        onChange={(e) => setSubject(e.target.value)}
                                        placeholder="Enter email subject..."
                                    />
                                </Grid>
                                <Grid size={12}>
                                    <TextField
                                        fullWidth
                                        label="Email Body (HTML supported)"
                                        multiline
                                        rows={20}
                                        value={content}
                                        onChange={(e) => setContent(e.target.value)}
                                        placeholder="<html><body>...</body></html>"
                                    />
                                </Grid>
                            </Grid>
                        </Paper>
                    </Grid>
                    {showVariables && (
                        <Grid size={{ xs: 12, md: 2 }}>
                            <Paper sx={{ p: 2, position: 'sticky', top: 20 }}>
                                <Typography variant="h6" sx={{ mb: 1, fontSize: '1rem' }}>Variables</Typography>
                                <Typography variant="caption" color="text.secondary">Click to insert</Typography>
                                <Box sx={{ display: 'flex', flexDirection: 'column', gap: 0.5, mt: 1, maxHeight: 400, overflow: 'auto' }}>
                                    {templateVariables.map((v) => (
                                        <Button
                                            key={v}
                                            variant="outlined"
                                            size="small"
                                            onClick={() => insertVariable(v)}
                                            sx={{ justifyContent: 'flex-start', textTransform: 'none' }}
                                        >
                                            {v}
                                        </Button>
                                    ))}
                                </Box>
                            </Paper>
                        </Grid>
                    )}
                </Grid>
            </Box>
        </AuthenticatedLayout>
    );
};

export default EmailTemplateDesigner;
