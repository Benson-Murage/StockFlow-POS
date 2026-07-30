import Skeleton from '@mui/material/Skeleton';

export default function SkeletonBlock({ width = '100%', height = 24, variant = 'text' }) {
  return <Skeleton variant={variant} width={width} height={height} />;
}
