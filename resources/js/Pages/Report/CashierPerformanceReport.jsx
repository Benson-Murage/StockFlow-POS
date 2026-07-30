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
    Avatar,
} from "@mui/material";
import FindReplaceIcon from "@mui/icons-material/FindReplace";
import FileDownloadIcon from "@mui/icons-material/FileDownload";
import PersonIcon from "@mui/icons-material/Person";
import TrendingUpIcon from "@mui/icons-material/TrendingUp";
import dayjs from "dayjs";
import numeral from "numeral";
import { Bar, BarChart, CartesianGrid, XAxis, Legend, ResponsiveContainer } from "recharts";
import { ChartContainer, ChartTooltip, ChartTooltipContent } from "@/Components/ui/chart";

export default function CashierPerformanceReport({ stores, report, start_date, end_date }) {
    const [searchTerms, setSearchTerms] = useState({
        start_date: start_date || dayjs().startOf("month").format("YYYY-MM-DD"),
        end_date: end_date || dayjs().format("YYYY-MM-DD"),
        store: 'All',
    });

    const handleFieldChange = ({ target: { name, value } }) => {
        setSearchTerms({ ...searchTerms, [name]: value });
    };

    const refreshReport = () => {
        router.get('/reports/cashier-performance', searchTerms, {
            preserveState: true,
            preserveScroll: true,
            only: ["report"],
        });
    };

    const handleExport = () => {
        const params = new URLSearchParams({
            report_type: 'cashier_performance',
            start_date: searchTerms.start_date,
            end_date: searchTerms.end_date,
            store: searchTerms.store,
            format: 'csv',
        });
        window.location.href = `/reports/export?${params.toString()}`;
    };

    const chartData = report.cashiers?.map(c => ({
        name: c.name,
        sales: c.total_sales,
        profit: c.total_profit,
        transactions: c.total_transactions,
    })) || [];

    const getRoleColor = (role) => {
        switch (role) {
            case 'admin': return 'error';
            case 'manager': return 'warning';
            case 'cashier': return 'primary';
            default: return 'default';
        }
    };

    return (
        <AuthenticatedLayout>
            <Head title="Cashier Performance" />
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
                            <Typography variant="h4" fontWeight="bold">{numeral(report.totals?.total_sales || 0).format('0,0.00')}</Typography>
                            <Typography variant="body2" color="text.secondary">Total Sales</Typography>
                        </CardContent>
                    </Card>
                </Grid>
                <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                    <Card>
                        <CardContent>
                            <Typography variant="h4" fontWeight="bold">{numeral(report.totals?.total_profit || 0).format('0,0.00')}</Typography>
                            <Typography variant="body2" color="text.secondary">Total Profit</Typography>
                        </CardContent>
                    </Card>
                </Grid>
                <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                    <Card>
                        <CardContent>
                            <Typography variant="h4" fontWeight="bold">{numeral(report.totals?.cash_handled || 0).format('0,0.00')}</Typography>
                            <Typography variant="body2" color="text.secondary">Cash Handled</Typography>
                        </CardContent>
                    </Card>
                </Grid>
                <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                    <Card>
                        <CardContent>
                            <Typography variant="h4" fontWeight="bold">{numeral(report.totals?.refunds || 0).format('0,0.00')}</Typography>
                            <Typography variant="body2" color="text.secondary">Refunds</Typography>
                        </CardContent>
                    </Card>
                </Grid>
            </Grid>

            <Box sx={{ mt: 4 }}>
                <Card>
                    <CardHeader><Typography>Cashier Performance Details</Typography></CardHeader>
                    <CardContent>
                        <TableContainer>
                            <Table>
                                <TableHead>
                                    <TableRow>
                                        <TableCell>Cashier</TableCell>
                                        <TableCell>Role</TableCell>
                                        <TableCell align="right">Sales</TableCell>
                                        <TableCell align="right">Profit</TableCell>
                                        <TableCell align="right">Transactions</TableCell>
                                        <TableCell align="right">Cash Handled</TableCell>
                                        <TableCell align="right">Refunds</TableCell>
                                        <TableCell align="right">Avg. Sale</TableCell>
                                    </TableRow>
                                </TableHead>
                                <TableBody>
                                    {report.cashiers?.map((cashier) => (
                                        <TableRow key={cashier.id}>
                                            <TableCell>
                                                <Box display="flex" alignItems="center" gap={1}>
                                                    <Avatar sx={{ width: 32, height: 32, bgcolor: 'primary.main' }}>
                                                        <PersonIcon fontSize="small" />
                                                    </Avatar>
                                                    {cashier.name}
                                                </Box>
                                            </TableCell>
                                            <TableCell><Chip label={cashier.role} size="small" color={getRoleColor(cashier.role)} /></TableCell>
                                            <TableCell align="right">{numeral(cashier.total_sales).format('0,0.00')}</TableCell>
                                            <TableCell align="right">{numeral(cashier.total_profit).format('0,0.00')}</TableCell>
                                            <TableCell align="right">{numeral(cashier.total_transactions).format('0,0')}</TableCell>
                                            <TableCell align="right">{numeral(cashier.cash_handled).format('0,0.00')}</TableCell>
                                            <TableCell align="right" sx={{ color: 'error.main' }}>{numeral(cashier.refunds).format('0,0.00')}</TableCell>
                                            <TableCell align="right">{numeral(cashier.avg_transaction).format('0,0.00')}</TableCell>
                                        </TableRow>
                                    ))}
                                    {(!report.cashiers || report.cashiers.length === 0) && (
                                        <TableRow><TableCell colSpan={8} align="center">No data available</TableCell></TableRow>
                                    )}
                                </TableBody>
                            </Table>
                        </TableContainer>
                    </CardContent>
                </Card>
            </Box>

            <Box sx={{ mt: 4 }}>
                <Card>
                    <CardHeader><Typography>Sales by Cashier</Typography></CardHeader>
                    <CardContent sx={{ minHeight: '350px', pt: 3 }}>
                        <ChartContainer config={{ "Sales": { color: "var(--chart-1)" }, "Profit": { color: "var(--chart-3)" } }} className="h-[300px] w-full">
                                <BarChart data={chartData} margin={{ top: 20 }}>
                                    <CartesianGrid vertical={false} />
                                    <XAxis dataKey="name" />
                                    <Legend />
                                    <Bar dataKey="sales" fill="var(--chart-1)" radius={4} label={{ position: 'top', formatter: (value) => numeral(value).format('0,0') }} />
                                    <Bar dataKey="profit" fill="var(--chart-3)" radius={4} label={{ position: 'top', formatter: (value) => numeral(value).format('0,0') }} />
                                    <ChartTooltip content={<ChartTooltipContent formatter={(value) => numeral(value).format('0,0.00')} />} />
                                </BarChart>
                            </ChartContainer>
                    </CardContent>
                </Card>
            </Box>
        </AuthenticatedLayout>
    );
}
