import React from 'react';
import { Box, Typography } from '@mui/material';

const Ticker = ({ message }) => {
    if (!message) return null;

    return (
        <Box
            sx={{
                width: '100%',
                overflow: 'hidden',
                bgcolor: 'primary.main',
                color: 'primary.contrastText',
                py: 0.75,
                whiteSpace: 'nowrap',
                position: 'relative',
                zIndex: 1300,
                borderBottom: '1px solid rgba(255,255,255,0.2)',
            }}
        >
            <Box
                sx={{
                    display: 'inline-block',
                    animation: 'ticker-scroll 25s linear infinite',
                    '&:hover': {
                        animationPlayState: 'paused',
                    },
                }}
            >
                <Typography
                    variant="body2"
                    sx={{
                        display: 'inline-block',
                        pl: '100%',
                        fontWeight: 500,
                        fontSize: '0.875rem',
                    }}
                >
                    {message}
                </Typography>
                <Typography
                    variant="body2"
                    sx={{
                        display: 'inline-block',
                        pl: '3rem',
                        fontWeight: 500,
                        fontSize: '0.875rem',
                    }}
                >
                    {message}
                </Typography>
            </Box>
            <style>
                {`
                    @keyframes ticker-scroll {
                        0% {
                            transform: translateX(0);
                        }
                        100% {
                            transform: translateX(-50%);
                        }
                    }
                `}
            </style>
        </Box>
    );
};

export default Ticker;
