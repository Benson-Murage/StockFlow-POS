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
import Swal from "sweetalert2";
import axios from "axios";

const smsTemplates = [
    { id: 'order_ready', name: 'Order Ready', template: 'Hi {{customer_name}}, your order #{{order_number}} is ready for pickup.' },
    { id: 'payment_confirm', name: 'Payment Confirmation', template: 'Payment of {{amount}} received for order #{{order_number}}.' },
    { id: 'appointment_reminder', name: 'Appointment Reminder', template: 'Reminder: You have an appointment on {{date}} at {{time}}.' },
    { id: 'promo', name: 'Promotional', template: 'Special offer: {{offer}} - valid until {{expiry_date}}.' },
];

const SmsTemplateDesigner = () => {
    const [activeTab, setActiveTab] = useState('order_ready');
    const [templates, setTemplates] = useState(smsTemplates);
    const [saving, setSaving] = useState(false);
    const [charCount, setCharCount] = useState(0);

    const currentTemplate = templates.find(t => t.id === activeTab) || templates[0];

    useEffect(() => {
        setCharCount(currentTemplate?.template?.length || 0);
    }, [currentTemplate]);

    const updateTemplate = (field, value) => {
        const updated = templates.map(t => t.id === activeTab ? { ...t, [field]: value } : t);
        setTemplates(updated);
    };

    const saveTemplates = async () => {
        setSaving(true);
        try {
            localStorage.setItem('sms_templates', JSON.stringify(templates));
            await axios.post('/settings/save-template', {
                template_name: 'sms_templates',
                template: JSON.stringify(templates),
            });
            Swal.fire('Success!', 'SMS templates saved', 'success');
        } catch {
            Swal.fire('Error', 'Failed to save templates', 'error');
        } finally {
            setSaving(false);
        }
    };

    const sendTestSms = async () => {
        Swal.fire('Test SMS', 'In production, this would send an SMS via your gateway.', 'info');
    };

    return (
        <AuthenticatedLayout>
            <Head title="SMS Templates" />
            <Box sx={{ maxWidth: 1000, mx: 'auto', mt: 2 }}>
                <Box display="flex" justifyContent="space-between" alignItems="center" mb={2}>
                    <Typography variant="h5" fontWeight="bold">SMS Template Manager</Typography>
                    <Box display="flex" gap={1}>
                        <Button variant="outlined" startIcon={<SendIcon />} onClick={sendTestSms}>
                            SEND TEST
                        </Button>
                        <Button variant="contained" startIcon={<SaveIcon />} onClick={saveTemplates} disabled={saving}>
                            {saving ? 'Saving...' : 'SAVE'}
                        </Button>
                    </Box>
                </Box>

                <Paper sx={{ p: 2 }}>
                    <Tabs value={activeTab} onChange={(e, v) => setActiveTab(v)} variant="scrollable">
                        {templates.map((t) => (
                            <Tab key={t.id} label={t.name} value={t.id} />
                        ))}
                    </Tabs>
                    <Divider sx={{ my: 2 }} />

                    <Grid container spacing={2}>
                        <Grid size={12}>
                            <TextField
                                fullWidth
                                label="Template Name"
                                size="small"
                                value={currentTemplate?.name || ''}
                                onChange={(e) => updateTemplate('name', e.target.value)}
                            />
                        </Grid>
                        <Grid size={12}>
                            <TextField
                                fullWidth
                                label="Message Body"
                                multiline
                                rows={4}
                                value={currentTemplate?.template || ''}
                                onChange={(e) => updateTemplate('template', e.target.value)}
                                helperText={`${charCount} characters`}
                                placeholder="Enter SMS message..."
                            />
                        </Grid>
                        <Grid size={12}>
                            <Box sx={{ bgcolor: 'grey.50', p: 2, borderRadius: 1 }}>
                                <Typography variant="subtitle2" sx={{ mb: 1 }}>Preview</Typography>
                                <Typography variant="body2">
                                    {currentTemplate?.template || 'Your message will appear here...'}
                                </Typography>
                            </Box>
                        </Grid>
                    </Grid>
                </Paper>
            </Box>
        </AuthenticatedLayout>
    );
};

export default SmsTemplateDesigner;
