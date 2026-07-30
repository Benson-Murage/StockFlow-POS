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
} from "@mui/material";
import FindReplaceIcon from "@mui/icons-material/FindReplace";
import FileDownloadIcon from "@mui/icons-material/FileDownload";
import TrendingUpIcon from "@mui/icons-material/TrendingUp";
import TrendingDownIcon from "@mui/icons-material/TrendingDown";
import dayjs from "dayjs";
import numeral from "numeral";
import { Bar, BarChart, CartesianGrid, XAxis, Legend, LineChart, Line, ResponsiveContainer } from "recharts";
import { Card, CardContent, CardHeader, CardTitle } from "@/Components/ui/card";

export default function ProfitLossReport({ stores, report }) {
    const [searchTerms, setSearchTerms] = useState({
        start_date: dayjs().startOf("month").format("YYYY-MM-DD"),
        end_date: dayjs().format("YYYY-MM-DD"),
        store: 'All',
    });

    const handleFieldChange = ({ target: { name, value } }) => {
        setSearchTerms({
            ...searchTerms,
            [name]: value,
        });
    };

    const refreshReport = (url) => {
        router.get(
            url,
            searchTerms,
            {
                preserveState: true,
                preserveScroll: true,
                only: ["report"],
                onSuccess: (response) => {
                    setReport(response.props.report);
                },
            }
        );
    };

    const handleExport = () => {
        const params = new URLSearchParams({
            report_type: 'profit_loss',
            start_date: searchTerms.start_date,
            end_date: searchTerms.end_date,
            store: searchTerms.store,
            format: 'csv',
        });
        window.location.href = `/reports/export?${params.toString()}`;
    };

    const formatPercent = (value) => {
        return numeral(value).format('0,0.00') + '%';
    };

    const chartData = [
        { name: 'Gross Profit', value: report.gross_profit || 0 },
        { name: 'Expenses', value: report.total_expenses || 0 },
        { name: 'Net Profit', value: report.net_profit || 0 },
    ];

    const expenseBreakdown = report.operating_expenses?.map(e => ({
        name: e.source || 'Other',
        value: e.total_expenses || 0,
    })) || [];

    return (
        <AuthenticatedLayout>
            <Head title="Profit & Loss Report" />
            <Grid container spacing={2} alignItems="center" sx={{ width: "100%", mt: "1rem" }} justifyContent={"center"}>
                <Grid size={{ xs: 12, sm: 3 }}>
                    <TextField
                        label="Store"
                        name="store"
                        fullWidth
                        select
                        slotProps={{ inputLabel: { shrink: true } }}
                        value={searchTerms.store}
                        onChange={handleFieldChange}
                    >
                        <MenuItem value={'All'}>All</MenuItem>
                        {stores.map((store) => (
                            <MenuItem key={store.id} value={store.id}>
                                {store.name}
                            </MenuItem>
                        ))}
                    </TextField>
                </Grid>

                <Grid size={{ xs: 6, sm: 3, md: 2 }}>
                    <TextField
                        label="Start Date"
                        name="start_date"
                        fullWidth
                        type="date"
                        slotProps={{ inputLabel: { shrink: true } }}
                        value={searchTerms.start_date}
                        onChange={handleFieldChange}
                    />
                </Grid>

                <Grid size={{ xs: 6, sm: 3, md: 2 }}>
                    <TextField
                        label="End Date"
                        name="end_date"
                        fullWidth
                        type="date"
                        slotProps={{ inputLabel: { shrink: true } }}
                        value={searchTerms.end_date}
                        onChange={handleFieldChange}
                    />
                </Grid>

                <Grid size={{ xs: 12, sm: 2, md: 1 }}>
                    <Button
                        variant="contained"
                        onClick={() => refreshReport('/reports/profit-loss')}
                        sx={{ height: "100%" }}
                        size="large"
                        fullWidth
                    >
                        <FindReplaceIcon />
                    </Button>
                </Grid>

                <Grid size={{ xs: 12, sm: 2, md: 1 }}>
                    <Button
                        variant="outlined"
                        onClick={handleExport}
                        sx={{ height: "100%" }}
                        size="large"
                        fullWidth
                        startIcon={<FileDownloadIcon />}
                    >
                        CSV
                    </Button>
                </Grid>
            </Grid>

            <Grid container width={'100%'} justifyContent={'center'} spacing={2} sx={{ mt: 2, display: 'flex', alignItems: 'stretch' }}>
                <Grid size={{ xs: 12, md: 4 }} sx={{ display: 'flex', flexDirection: 'column' }}>
                    <TableContainer component={Paper} sx={{ flex: 1 }}>
                        <Table>
                            <TableHead>
                                <TableRow>
                                    <TableCell colSpan={2}>
                                        <Typography variant="h6" fontWeight="bold">Revenue</Typography>
                                    </TableCell>
                                </TableRow>
                            </TableHead>
                            <TableBody>
                                <TableRow>
                                    <TableCell>Total Sales</TableCell>
                                    <TableCell align="right">{numeral(report.total_sales || 0).format('0,0.00')}</TableCell>
                                </TableRow>
                                <TableRow>
                                    <TableCell>Discounts</TableCell>
                                    <TableCell align="right" sx={{ color: 'error.main' }}>-{numeral(report.total_discount || 0).format('0,0.00')}</TableCell>
                                </TableRow>
                                <TableRow>
                                    <TableCell><strong>Net Sales</strong></TableCell>
                                    <TableCell align="right"><strong>{numeral(report.net_sales || 0).format('0,0.00')}</strong></TableCell>
                                </TableRow>
                                <TableRow>
                                    <TableCell>Cost of Goods Sold</TableCell>
                                    <TableCell align="right" sx={{ color: 'error.main' }}>-{numeral(report.cogs || 0).format('0,0.00')}</TableCell>
                                </TableRow>
                                <TableRow>
                                    <TableCell><strong>Gross Profit</strong></TableCell>
                                    <TableCell align="right"><strong>{numeral(report.gross_profit || 0).format('0,0.00')}</strong></TableCell>
                                </TableRow>
                                <TableRow>
                                    <TableCell>Gross Margin</TableCell>
                                    <TableCell align="right">
                                        <Chip label={formatPercent(report.gross_profit_margin || 0)} color={report.gross_profit_margin > 0 ? 'success' : 'error'} size="small" />
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </TableContainer>
                </Grid>

                <Grid size={{ xs: 12, md: 4 }} sx={{ display: 'flex', flexDirection: 'column' }}>
                    <TableContainer component={Paper} sx={{ flex: 1 }}>
                        <Table>
                            <TableHead>
                                <TableRow>
                                    <TableCell colSpan={2}>
                                        <Typography variant="h6" fontWeight="bold">Operating Expenses</Typography>
                                    </TableCell>
                                </TableRow>
                            </TableHead>
                            <TableBody>
                                {report.operating_expenses?.map((expense, idx) => (
                                    <TableRow key={idx}>
                                        <TableCell>{expense.source || 'Other'}</TableCell>
                                        <TableCell align="right">{numeral(expense.total_expenses || 0).format('0,0.00')}</TableCell>
                                    </TableRow>
                                ))}
                                <TableRow>
                                    <TableCell>Salary Expense</TableCell>
                                    <TableCell align="right" sx={{ color: 'error.main' }}>-{numeral(report.salary_expense || 0).format('0,0.00')}</TableCell>
                                </TableRow>
                                <TableRow>
                                    <TableCell><strong>Total Expenses</strong></TableCell>
                                    <TableCell align="right"><strong>{numeral(report.total_expenses || 0).format('0,0.00')}</strong></TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </TableContainer>
                </Grid>

                <Grid size={{ xs: 12, md: 4 }} sx={{ display: 'flex', flexDirection: 'column' }}>
                    <TableContainer component={Paper} sx={{ flex: 1, bgcolor: report.net_profit >= 0 ? 'success.light' : 'error.light' }}>
                        <Table>
                            <TableHead>
                                <TableRow>
                                    <TableCell colSpan={2}>
                                        <Typography variant="h6" fontWeight="bold">Net Profit</Typography>
                                    </TableCell>
                                </TableRow>
                            </TableHead>
                            <TableBody>
                                <TableRow>
                                    <TableCell><strong>Net Profit</strong></TableCell>
                                    <TableCell align="right">
                                        <Box display="flex" alignItems="center" justifyContent="flex-end" gap={1}>
                                            {report.net_profit >= 0 ? <TrendingUpIcon color="success" /> : <TrendingDownIcon color="error" />}
                                            <strong>{numeral(report.net_profit || 0).format('0,0.00')}</strong>
                                        </Box>
                                    </TableCell>
                                </TableRow>
                                <TableRow>
                                    <TableCell>Net Profit Margin</TableCell>
                                    <TableCell align="right">
                                        <Chip label={formatPercent(report.net_profit_margin || 0)} color={report.net_profit_margin >= 0 ? 'success' : 'error'} />
                                    </TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </TableContainer>
                </Grid>
            </Grid>

            <Grid container width={'100%'} justifyContent={'center'} sx={{ mt: 4 }} spacing={2}>
                <Grid size={{ xs: 12, md: 6 }}>
                    <Card>
                        <CardHeader>
                            <CardTitle>Profit Breakdown</CardTitle>
                        </CardHeader>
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
                </Grid>

                {expenseBreakdown.length > 0 && (
                    <Grid size={{ xs: 12, md: 6 }}>
                        <Card>
                            <CardHeader>
                                <CardTitle>Expense Breakdown</CardTitle>
                            </CardHeader>
                            <CardContent sx={{ minHeight: '350px', pt: 3 }}>
                                <ResponsiveContainer width="100%" height={250}>
                                    <BarChart data={expenseBreakdown} margin={{ top: 20 }}>
                                        <CartesianGrid vertical={false} />
                                        <XAxis dataKey="name" />
                                        <Legend />
                                        <Bar dataKey="value" fill="var(--chart-3)" radius={4} label={{ position: 'top', formatter: (value) => numeral(value).format('0,0') }} />
                                    </BarChart>
                                </ResponsiveContainer>
                            </CardContent>
                        </Card>
                    </Grid>
                )}
            </Grid>

        </AuthenticatedLayout>
    );
}
