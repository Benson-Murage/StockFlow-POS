import * as React from "react";
import { useState } from "react";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout";
import { Head, router } from "@inertiajs/react";
import Grid from "@mui/material/Grid";
import {
    Button,
    TextField,
    MenuItem,
    TableContainer,
    Paper,
    Table,
    TableHead,
    TableRow,
    TableCell,
    TableBody,
    Typography,
    Box,
    Chip,
    Card,
    CardContent,
    CardHeader,
    Tabs,
    Tab,
    IconButton,
} from "@mui/material";
import ArrowBackIcon from '@mui/icons-material/ArrowBack';
import FindReplaceIcon from "@mui/icons-material/FindReplace";
import FileDownloadIcon from "@mui/icons-material/FileDownload";
import TrendingUpIcon from "@mui/icons-material/TrendingUp";
import TrendingDownIcon from "@mui/icons-material/TrendingDown";
import RemoveShoppingCartIcon from "@mui/icons-material/RemoveShoppingCart";
import InventoryIcon from '@mui/icons-material/Inventory';
import dayjs from "dayjs";
import numeral from "numeral";
import { Bar, BarChart, CartesianGrid, XAxis, Legend, ResponsiveContainer } from "recharts";
import { ChartContainer, ChartTooltip, ChartTooltipContent } from "@/Components/ui/chart";

function TabPanel({ children, value, index }) {
    return (
        <div role="tabpanel" hidden={value !== index}>
            {value === index && <Box sx={{ mt: 2 }}>{children}</Box>}
        </div>
    );
}

export default function ProductVelocityReport({ stores, report }) {
    const safeReport = report || {};
    const summary = safeReport.summary || {};
    const fastMoving = Array.isArray(safeReport.fast_moving) ? safeReport.fast_moving : [];
    const mediumMoving = Array.isArray(safeReport.medium_moving) ? safeReport.medium_moving : [];
    const slowMoving = Array.isArray(safeReport.slow_moving) ? safeReport.slow_moving : [];
    const deadStock = Array.isArray(safeReport.dead_stock) ? safeReport.dead_stock : [];
    const safeStores = Array.isArray(stores) ? stores : [];

    const [searchTerms, setSearchTerms] = useState({
        start_date: dayjs().subtract(3, 'month').format("YYYY-MM-DD"),
        end_date: dayjs().format("YYYY-MM-DD"),
        store: 'All',
    });
    const [tabValue, setTabValue] = useState(0);

    const handleFieldChange = ({ target: { name, value } }) => {
        setSearchTerms({ ...searchTerms, [name]: value });
    };

    const refreshReport = () => {
        router.get('/reports/product-velocity', searchTerms, {
            preserveState: true,
            preserveScroll: true,
            only: ["report"],
        });
    };

    const handleExport = () => {
        const params = new URLSearchParams({
            report_type: 'product_velocity',
            start_date: searchTerms.start_date,
            end_date: searchTerms.end_date,
            store: searchTerms.store,
            format: 'csv',
        });
        window.location.href = `/reports/export?${params.toString()}`;
    };

    const handleBack = () => {
        router.visit('/reports');
    };

    const chartData = [
        { name: 'Fast Moving', value: summary.fast ?? 0 },
        { name: 'Medium Moving', value: summary.medium ?? 0 },
        { name: 'Slow Moving', value: summary.slow ?? 0 },
        { name: 'Dead Stock', value: summary.dead ?? 0 },
    ];

    return (
        <AuthenticatedLayout>
            <Head title="Product Velocity Report" />
            <Box sx={{ display: 'flex', alignItems: 'center', gap: 2, width: "100%", mt: "1rem" }} justifyContent={"space-between"}>
                <IconButton onClick={handleBack} size="large" aria-label="Back to reports">
                    <ArrowBackIcon />
                </IconButton>
                <Grid container spacing={2} alignItems="center" justifyContent={"center"} sx={{ flex: 1 }}>
                    <Grid size={{ xs: 12, sm: 3 }}>
                        <TextField label="Store" name="store" fullWidth select slotProps={{ inputLabel: { shrink: true } }} value={searchTerms.store} onChange={handleFieldChange}>
                            <MenuItem value={'All'}>All</MenuItem>
                            {safeStores.map((store) => <MenuItem key={store.id} value={store.id}>{store.name}</MenuItem>)}
                        </TextField>
                    </Grid>
                    <Grid size={{ xs: 6, sm: 3, md: 2 }}>
                        <TextField label="Start Date" name="start_date" fullWidth type="date" slotProps={{ inputLabel: { shrink: true } }} value={searchTerms.start_date} onChange={handleFieldChange} />
                    </Grid>
                    <Grid size={{ xs: 6, sm: 3, md: 2 }}>
                        <TextField label="End Date" name="end_date" fullWidth type="date" slotProps={{ inputLabel: { shrink: true } }} value={searchTerms.end_date} onChange={handleFieldChange} />
                    </Grid>
                    <Grid size={{ xs: 6, sm: 2, md: 1 }}>
                        <Button variant="contained" onClick={refreshReport} sx={{ height: "100%" }} size="large" fullWidth><FindReplaceIcon /></Button>
                    </Grid>
                    <Grid size={{ xs: 6, sm: 2, md: 1 }}>
                        <Button variant="outlined" onClick={handleExport} sx={{ height: "100%" }} size="large" fullWidth startIcon={<FileDownloadIcon />}>CSV</Button>
                    </Grid>
                </Grid>
            </Box>

            <Grid container spacing={2} sx={{ mt: 2, display: 'flex', alignItems: 'stretch' }}>
                <Grid size={{ xs: 12, sm: 3 }}>
                    <Card>
                        <CardContent>
                            <Box display="flex" alignItems="center" gap={2}>
                                <TrendingUpIcon sx={{ fontSize: 40, color: 'success.main' }} />
                                <Box>
                                    <Typography variant="h4" fontWeight="bold">{summary.fast ?? 0}</Typography>
                                    <Typography variant="body2" color="text.secondary">Fast Moving Products</Typography>
                                </Box>
                            </Box>
                        </CardContent>
                    </Card>
                </Grid>
                <Grid size={{ xs: 12, sm: 3 }}>
                    <Card>
                        <CardContent>
                            <Box display="flex" alignItems="center" gap={2}>
                                <TrendingDownIcon sx={{ fontSize: 40, color: 'warning.main' }} />
                                <Box>
                                    <Typography variant="h4" fontWeight="bold">{summary.medium ?? 0}</Typography>
                                    <Typography variant="body2" color="text.secondary">Medium Moving Products</Typography>
                                </Box>
                            </Box>
                        </CardContent>
                    </Card>
                </Grid>
                <Grid size={{ xs: 12, sm: 3 }}>
                    <Card>
                        <CardContent>
                            <Box display="flex" alignItems="center" gap={2}>
                                <TrendingDownIcon sx={{ fontSize: 40, color: 'error.main' }} />
                                <Box>
                                    <Typography variant="h4" fontWeight="bold">{summary.slow ?? 0}</Typography>
                                    <Typography variant="body2" color="text.secondary">Slow Moving Products</Typography>
                                </Box>
                            </Box>
                        </CardContent>
                    </Card>
                </Grid>
                <Grid size={{ xs: 12, sm: 3 }}>
                    <Card>
                        <CardContent>
                            <Box display="flex" alignItems="center" gap={2}>
                                <InventoryIcon sx={{ fontSize: 40, color: 'grey.600' }} />
                                <Box>
                                    <Typography variant="h4" fontWeight="bold">{summary.dead ?? 0}</Typography>
                                    <Typography variant="body2" color="text.secondary">Dead Stock Products</Typography>
                                </Box>
                            </Box>
                        </CardContent>
                    </Card>
                </Grid>
            </Grid>

            <Box sx={{ mt: 4 }}>
                <Card>
                    <CardHeader>
                        <Typography>Product Velocity Analysis</Typography>
                    </CardHeader>
                    <CardContent>
                        <Tabs value={tabValue} onChange={(e, v) => setTabValue(v)} variant="fullWidth">
                            <Tab label={`Fast Moving (${fastMoving.length})`} />
                            <Tab label={`Medium Moving (${mediumMoving.length})`} />
                            <Tab label={`Slow Moving (${slowMoving.length})`} />
                            <Tab label={`Dead Stock (${deadStock.length})`} />
                        </Tabs>

                        <TabPanel value={tabValue} index={0}>
                            <VelocityTable products={fastMoving} type="fast" />
                        </TabPanel>
                        <TabPanel value={tabValue} index={1}>
                            <VelocityTable products={mediumMoving} type="medium" />
                        </TabPanel>
                        <TabPanel value={tabValue} index={2}>
                            <VelocityTable products={slowMoving} type="slow" />
                        </TabPanel>
                        <TabPanel value={tabValue} index={3}>
                            <VelocityTable products={deadStock} type="dead" />
                        </TabPanel>
                    </CardContent>
                </Card>
            </Box>

            <Box sx={{ mt: 4 }}>
                <Card>
                    <CardHeader><Typography>Velocity Distribution</Typography></CardHeader>
                    <CardContent sx={{ minHeight: '350px', pt: 3 }}>
                        <ResponsiveContainer width="100%" height={250}>
                            <BarChart data={chartData} margin={{ top: 20 }}>
                                <CartesianGrid vertical={false} />
                                <XAxis dataKey="name" />
                                <Legend />
                                <Bar dataKey="value" fill="var(--chart-1)" radius={4} label={{ position: 'top', formatter: (value) => numeral(value).format('0,0') }} />
                            </BarChart>
                        </ResponsiveContainer>
                    </CardContent>
                </Card>
            </Box>
        </AuthenticatedLayout>
    );
}

function VelocityTable({ products, type }) {
    const getColor = (type) => {
        if (type === 'fast') return 'success';
        if (type === 'medium') return 'warning';
        if (type === 'dead') return 'default';
        return 'error';
    };

    const getLabel = (type) => {
        if (type === 'fast') return 'Fast Moving';
        if (type === 'medium') return 'Medium Moving';
        if (type === 'dead') return 'Dead Stock';
        return 'Slow Moving';
    };

    const items = Array.isArray(products) ? products : [];

    return (
        <TableContainer>
            <Table>
                <TableHead>
                    <TableRow>
                        <TableCell>Product</TableCell>
                        <TableCell align="right">Qty Sold</TableCell>
                        <TableCell align="right">Revenue</TableCell>
                        <TableCell align="right">Current Stock</TableCell>
                        <TableCell align="right">Velocity Score</TableCell>
                        <TableCell align="right">Category</TableCell>
                    </TableRow>
                </TableHead>
                <TableBody>
                    {items.map((p, idx) => (
                        <TableRow key={idx}>
                            <TableCell>{p?.name}</TableCell>
                            <TableCell align="right">{numeral(p?.qty_sold ?? 0).format('0,0')}</TableCell>
                            <TableCell align="right">{numeral(p?.revenue ?? 0).format('0,0.00')}</TableCell>
                            <TableCell align="right">{numeral(p?.current_stock ?? 0).format('0,0')}</TableCell>
                            <TableCell align="right"><strong>{p?.velocity_score ?? 0}</strong></TableCell>
                            <TableCell align="right"><Chip label={getLabel(type)} size="small" color={getColor(type)} /></TableCell>
                        </TableRow>
                    ))}
                    {items.length === 0 && (
                        <TableRow><TableCell colSpan={6} align="center">No products found</TableCell></TableRow>
                    )}
                </TableBody>
            </Table>
        </TableContainer>
    );
}
