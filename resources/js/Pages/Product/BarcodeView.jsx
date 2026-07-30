import React, { useEffect, useState } from 'react';
import { sanitizeHtml } from '@/lib/sanitizeHtml';
import { usePage, Head } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Box, Grid, Button, IconButton } from '@mui/material';
import ArrowBackIcon from '@mui/icons-material/ArrowBack';
import PrintIcon from '@mui/icons-material/Print';
import Swal from 'sweetalert2';
import Alpine from 'alpinejs';
import numeral from 'numeral';
import Mustache from 'mustache';
import { router } from '@inertiajs/react';
const BarcodeView = ({ product, template, barcode_settings, }) => {
    const [renderedTemplate, setRenderedTemplate] = useState('');

    const handleBack = () => {
        router.visit('/products');
    };

    useEffect(() => {
        const renderTemplate = async () => {
            try {
                // e.g. {{quotation.name}} will render "Sample Quotation"
                // e.g. {{#quotation.items}}<p>{{name}}: {{price}}</p>{{/quotation.items}}
                const renderedTemplate = Mustache.render(template, {product_name:product.name, price:product.price, logo:window.location.origin +"/" +barcode_settings.shop_logo});
                setRenderedTemplate(renderedTemplate);
                if (!window.Alpine || !window.Alpine.version) {
                    window.Alpine = Alpine
                    Alpine.start();
                }
             } catch (error) {
                Swal.fire('Error', 'Failed to render template', 'error');
            }
        };
        renderTemplate();
    }, [template]);

    return (
        <>
            <Head title="Barcode" />
            <Box sx={{ display: 'flex', alignItems: 'center', gap: 2, mb: 2 }}>
                <IconButton onClick={handleBack} size="large" aria-label="Back to products">
                    <ArrowBackIcon />
                </IconButton>
            </Box>
            <div dangerouslySetInnerHTML={{ __html: sanitizeHtml(renderedTemplate) }} />
        </>
    );
};

export default BarcodeView;

