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
} from "@mui/material";
import FindReplaceIcon from "@mui/icons-material/FindReplace";
import FileDownloadIcon from "@mui/icons-material/FileDownload";
import ShoppingCartIcon from "@mui/icons-material/ShoppingCart";
import dayjs from "dayjs";
import numeral from "numeral";
import { Bar, BarChart, CartesianGrid, XAxis, Legend, ResponsiveContainer, PieChart, Pie, Cell } from "recharts";
import { ChartContainer, ChartTooltip, ChartTooltipContent } from "@/Components/ui/chart";

const COLORS = ['#0088FE', '#00C49F', '#FFBB28', '#FF8042', '#8884D8', '#82CA9D'];

export default function PurchaseAnalyticsReport({ stores, report }) {
    const [searchTerms, setSearchTerms] = useState({
        start_date: dayjs().startOf("month").format("YYYY-MM-DD"),
        end_date: dayjs().format("YYYY-MM-DD"),
        store: 'All',
    });

    const handleFieldChange = ({ target: { name, value } }) => {
        setSearchTerms({ ...searchTerms, [name]: value });
    };

    const refreshReport = () => {
        router.get('/reports/purchase-analytics', searchTerms, {
            preserveState: true,
            preserveScroll: true,
            only: ["report"],
        });
    };

    const handleExport = () => {
        const params = new URLSearchParams({
            report_type: 'purchase_analytics',
            start_date: searchTerms.start_date,
            end_date: searchTerms.end_date,
            store: searchTerms.store,
            format: 'csv',
        });
        window.location.href = `/reports/export?${params.toString()}`;
    };

    const paymentData = report.payment_methods?.map(p => ({
        name: p.payment_method || 'Other',
        value: p.total,
    })) || [];

    const vendorData = report.top_vendors?.map(v => ({
        name: v.vendor,
        purchases: v.total_purchases,
        paid: v.total_paid,
    })) || [];

    return (
        <AuthenticatedLayout>
            <Head title="Purchase Analytics" />
            <Grid container spacing={2} alignItems="center" sx={{ width: "100%", mt: "1rem" }} justifyContent={"center"}>
                <Grid size={{ xs: 12, sm: 3 }}>
                    <TextField label="Store" name="store" fullWidth select slotProps={{ inputLabel: { shrink: true } }} value={searchTerms.store} onChange={handleFieldChange}>
                        <MenuItem value={'All'}>All</MenuItem>
                        {stores.map((store) => <MenuItem key={store.id} value={store.id}>{store.name}</MenuItem>)}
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

            <Grid container spacing={2} sx={{ mt: 2, display: 'flex', alignItems: 'stretch' }}>
                <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                    <Card>
                        <CardContent>
                            <Typography variant="h4" fontWeight="bold">{numeral(report.total_purchases || 0).format('0,0.00')}</Typography>
                            <Typography variant="body2" color="text.secondary">Total Purchases</Typography>
                        </CardContent>
                    </Card>
                </Grid>
                <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                    <Card>
                        <CardContent>
                            <Typography variant="h4" fontWeight="bold">{numeral(report.total_paid || 0).format('0,0.00')}</Typography>
                            <Typography variant="body2" color="text.secondary">Total Paid</Typography>
                        </CardContent>
                    </Card>
                </Grid>
                <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                    <Card>
                        <CardContent>
                            <Typography variant="h4" fontWeight="bold" sx={{ color: 'error.main' }}>{numeral(report.total_due || 0).format('0,0.00')}</Typography>
                            <Typography variant="body2" color="text.secondary">Total Due</Typography>
                        </CardContent>
                    </Card>
                </Grid>
                <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                    <Card>
                        <CardContent>
                            <Typography variant="h4" fontWeight="bold">{numeral(report.purchase_count || 0).format('0,0')}</Typography>
                            <Typography variant="body2" color="text.secondary">Purchase Orders</Typography>
                        </CardContent>
                    </Card>
                </Grid>
            </Grid>

            <Grid container spacing={2} sx={{ mt: 4 }}>
                <Grid size={{ xs: 12, md: 6 }}>
                    <Card>
                        <CardHeader><Typography>Top Vendors</Typography></CardHeader>
                        <CardContent>
                            <TableContainer>
                                <Table>
                                    <TableHead>
                                        <TableRow>
                                            <TableCell>Vendor</TableCell>
                                            <TableCell align="right">Purchases</TableCell>
                                            <TableCell align="right">Paid</TableCell>
                                            <TableCell align="right">Orders</TableCell>
                                        </TableRow>
                                    </TableHead>
                                    <TableBody>
                                        {report.top_vendors?.map((v, idx) => (
                                            <TableRow key={idx}>
                                                <TableCell>{v.vendor}</TableCell>
                                                <TableCell align="right">{numeral(v.total_purchases).format('0,0.00')}</TableCell>
                                                <TableCell align="right">{numeral(v.total_paid).format('0,0.00')}</TableCell>
                                                <TableCell align="right">{v.purchase_count}</TableCell>
                                            </TableRow>
                                        ))}
                                        {(!report.top_vendors || report.top_vendors.length === 0) && (
                                            <TableRow><TableCell colSpan={4} align="center">No data available</TableCell></TableRow>
                                        )}
                                    </TableBody>
                                </Table>
                            </TableContainer>
                        </CardContent>
                    </Card>
                </Grid>

                <Grid size={{ xs: 12, md: 6 }}>
                    <Card>
                        <CardHeader><Typography>Top Purchased Items</Typography></CardHeader>
                        <CardContent>
                            <TableContainer>
                                <Table>
                                    <TableHead>
                                        <TableRow>
                                            <TableCell>Product</TableCell>
                                            <TableCell align="right">Qty</TableCell>
                                            <TableCell align="right">Value</TableCell>
                                        </TableRow>
                                    </TableHead>
                                    <TableBody>
                                        {report.top_items?.map((item, idx) => (
                                            <TableRow key={idx}>
                                                <TableCell>{item.name}</TableCell>
                                                <TableCell align="right">{numeral(item.total_qty).format('0,0')}</TableCell>
                                                <TableCell align="right">{numeral(item.total_value).format('0,0.00')}</TableCell>
                                            </TableRow>
                                        ))}
                                        {(!report.top_items || report.top_items.length === 0) && (
                                            <TableRow><TableCell colSpan={3} align="center">No data available</TableCell></TableRow>
                                        )}
                                    </TableBody>
                                </Table>
                            </TableContainer>
                        </CardContent>
                    </Card>
                </Grid>
            </Grid>

            <Box sx={{ mt: 4 }}>
                <Card>
                    <CardHeader><Typography>Payment Methods</Typography></CardHeader>
                    <CardContent sx={{ display: 'flex', justifyContent: 'center' }}>
                        {paymentData.length > 0 ? (
                            <ChartContainer config={{ "Payment Method": { color: "#8884d8" } }} className="h-[300px] w-full">
                                <PieChart>
                                    <Pie data={paymentData} cx="50%" cy="50%" labelLine={false} label={({ name, percent }) => `${name}: ${(percent * 100).toFixed(0)}%`} outerRadius={100} fill="#8884d8" dataKey="value">
                                        {paymentData.map((entry, index) => (
                                            <Cell key={`cell-${index}`} fill={COLORS[index % COLORS.length]} />
                                        ))}
                                    </Pie>
                                    <ChartTooltip content={<ChartTooltipContent formatter={(value) => numeral(value).format('0,0.00')} />} />
                                </PieChart>
                            </ChartContainer>
                        ) : (
                            <Typography variant="body2" color="text.secondary" sx={{ textAlign: 'center', py: 4 }}>No payment data available</Typography>
                        )}
                    </CardContent>
                </Card>
            </Box>
        </AuthenticatedLayout>
    );
}
