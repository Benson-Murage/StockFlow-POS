import * as React from "react";
import { useState, useEffect } from "react";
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
import StorefrontIcon from "@mui/icons-material/Storefront";
import TrendingUpIcon from "@mui/icons-material/TrendingUp";
import TrendingDownIcon from "@mui/icons-material/TrendingDown";
import dayjs from "dayjs";
import numeral from "numeral";
import { Bar, BarChart, CartesianGrid, XAxis, Legend, ResponsiveContainer } from "recharts";
import { ChartContainer, ChartTooltip, ChartTooltipContent } from "@/Components/ui/chart";

export default function BranchPerformanceReport({ report, start_date, end_date }) {
    const [searchTerms, setSearchTerms] = useState({
        start_date: start_date || dayjs().startOf("month").format("YYYY-MM-DD"),
        end_date: end_date || dayjs().format("YYYY-MM-DD"),
        store: 'All',
    });

    const handleFieldChange = ({ target: { name, value } }) => {
        setSearchTerms({ ...searchTerms, [name]: value });
    };

    const refreshReport = () => {
        router.get('/reports/branch-performance', searchTerms, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const handleExport = () => {
        const params = new URLSearchParams({
            report_type: 'branch_performance',
            start_date: searchTerms.start_date,
            end_date: searchTerms.end_date,
            format: 'csv',
        });
        window.location.href = `/reports/export?${params.toString()}`;
    };

    const chartData = report.branches?.map(b => ({
        name: b.name,
        sales: b.total_sales,
        profit: b.total_profit,
        expenses: b.total_expenses,
    })) || [];

    return (
        <AuthenticatedLayout>
            <Head title="Branch Performance" />
            <Grid container spacing={2} alignItems="center" sx={{ width: "100%", mt: "1rem" }} justifyContent={"center"}>
                <Grid size={{ xs: 12, sm: 3 }}>
                    <TextField label="Start Date" name="start_date" fullWidth type="date" slotProps={{ inputLabel: { shrink: true } }} value={searchTerms.start_date} onChange={handleFieldChange} />
                </Grid>
                <Grid size={{ xs: 12, sm: 3 }}>
                    <TextField label="End Date" name="end_date" fullWidth type="date" slotProps={{ inputLabel: { shrink: true } }} value={searchTerms.end_date} onChange={handleFieldChange} />
                </Grid>
                <Grid size={{ xs: 6, sm: 2 }}>
                    <Button variant="contained" onClick={refreshReport} sx={{ height: "100%" }} size="large" fullWidth><FindReplaceIcon /></Button>
                </Grid>
                <Grid size={{ xs: 6, sm: 2 }}>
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
                            <Typography variant="h4" fontWeight="bold">{numeral(report.totals?.total_transactions || 0).format('0,0')}</Typography>
                            <Typography variant="body2" color="text.secondary">Transactions</Typography>
                        </CardContent>
                    </Card>
                </Grid>
                <Grid size={{ xs: 12, sm: 6, md: 3 }}>
                    <Card>
                        <CardContent>
                            <Typography variant="h4" fontWeight="bold">{numeral(report.totals?.net_profit || 0).format('0,0.00')}</Typography>
                            <Typography variant="body2" color="text.secondary">Net Profit</Typography>
                        </CardContent>
                    </Card>
                </Grid>
            </Grid>

            <Box sx={{ mt: 4 }}>
                <Card>
                    <CardHeader><Typography>Branch Comparison</Typography></CardHeader>
                    <CardContent>
                        <TableContainer>
                            <Table>
                                <TableHead>
                                    <TableRow>
                                        <TableCell>Branch</TableCell>
                                        <TableCell align="right">Sales</TableCell>
                                        <TableCell align="right">Profit</TableCell>
                                        <TableCell align="right">Expenses</TableCell>
                                        <TableCell align="right">Net Profit</TableCell>
                                        <TableCell align="right">Transactions</TableCell>
                                        <TableCell align="right">Avg. Transaction</TableCell>
                                        <TableCell align="right">Users</TableCell>
                                    </TableRow>
                                </TableHead>
                                <TableBody>
                                    {report.branches?.map((branch) => (
                                        <TableRow key={branch.id}>
                                            <TableCell>
                                                <Box display="flex" alignItems="center" gap={1}>
                                                    <StorefrontIcon fontSize="small" color="primary" />
                                                    <strong>{branch.name}</strong>
                                                </Box>
                                            </TableCell>
                                            <TableCell align="right">{numeral(branch.total_sales).format('0,0.00')}</TableCell>
                                            <TableCell align="right">{numeral(branch.total_profit).format('0,0.00')}</TableCell>
                                            <TableCell align="right" sx={{ color: 'error.main' }}>{numeral(branch.total_expenses).format('0,0.00')}</TableCell>
                                            <TableCell align="right">
                                                <Chip label={numeral(branch.net_profit).format('0,0.00')} size="small" color={branch.net_profit >= 0 ? 'success' : 'error'} />
                                            </TableCell>
                                            <TableCell align="right">{numeral(branch.total_transactions).format('0,0')}</TableCell>
                                            <TableCell align="right">{numeral(branch.avg_transaction).format('0,0.00')}</TableCell>
                                            <TableCell align="right">{branch.users}</TableCell>
                                        </TableRow>
                                    ))}
                                    {(!report.branches || report.branches.length === 0) && (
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
                    <CardHeader><Typography>Sales vs Expenses by Branch</Typography></CardHeader>
                    <CardContent sx={{ minHeight: '350px', pt: 3 }}>
                        <ChartContainer config={{ "Sales": { color: "var(--chart-1)" }, "Expenses": { color: "var(--chart-3)" } }} className="h-[300px] w-full">
                                <BarChart data={chartData} margin={{ top: 20 }}>
                                    <CartesianGrid vertical={false} />
                                    <XAxis dataKey="name" />
                                    <Legend />
                                    <Bar dataKey="sales" fill="var(--chart-1)" radius={4} label={{ position: 'top', formatter: (value) => numeral(value).format('0,0') }} />
                                    <Bar dataKey="expenses" fill="var(--chart-3)" radius={4} label={{ position: 'top', formatter: (value) => numeral(value).format('0,0') }} />
                                    <ChartTooltip content={<ChartTooltipContent formatter={(value) => numeral(value).format('0,0.00')} />} />
                                </BarChart>
                            </ChartContainer>
                    </CardContent>
                </Card>
            </Box>
        </AuthenticatedLayout>
    );
}
