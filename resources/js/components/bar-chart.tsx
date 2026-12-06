import {
    Bar,
    BarChart,
    CartesianGrid,
    ReferenceLine,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';

type Datum = Record<string, string | number | null>;

type Props = {
    data: Datum[];
    categoryKey: string;
    valueKey: string;
    valueLabel: string;
    /** Horizontal bars suit long category names such as competency codes. */
    orientation?: 'vertical' | 'horizontal';
    maxValue?: number;
    threshold?: number;
    height?: number;
    formatValue?: (value: number) => string;
};

const tickStyle = { fill: 'var(--muted-foreground)', fontSize: 12 };

/**
 * A single-series bar chart with a hover tooltip and an optional threshold line.
 */
export function SimpleBarChart({
    data,
    categoryKey,
    valueKey,
    valueLabel,
    orientation = 'vertical',
    maxValue = 100,
    threshold,
    height = 280,
    formatValue = (value) => `${value}%`,
}: Props) {
    const horizontal = orientation === 'horizontal';
    const chartHeight = horizontal
        ? Math.max(height, data.length * 36 + 40)
        : height;

    return (
        <div style={{ height: chartHeight }} className="w-full">
            <ResponsiveContainer width="100%" height="100%">
                <BarChart
                    data={data}
                    layout={horizontal ? 'vertical' : 'horizontal'}
                    margin={{ top: 16, right: 16, bottom: 4, left: 0 }}
                    accessibilityLayer
                >
                    <CartesianGrid
                        stroke="var(--border)"
                        strokeDasharray="3 3"
                        horizontal={!horizontal}
                        vertical={horizontal}
                    />
                    {horizontal ? (
                        <>
                            <XAxis
                                type="number"
                                domain={[0, maxValue]}
                                tick={tickStyle}
                                tickLine={false}
                                axisLine={false}
                            />
                            <YAxis
                                type="category"
                                dataKey={categoryKey}
                                width={120}
                                tick={tickStyle}
                                tickLine={false}
                                axisLine={false}
                            />
                        </>
                    ) : (
                        <>
                            <XAxis
                                dataKey={categoryKey}
                                tick={tickStyle}
                                tickLine={false}
                                axisLine={false}
                                interval={0}
                            />
                            <YAxis
                                domain={[0, maxValue]}
                                width={40}
                                tick={tickStyle}
                                tickLine={false}
                                axisLine={false}
                                allowDecimals={false}
                            />
                        </>
                    )}
                    <Tooltip
                        cursor={{ fill: 'var(--muted)', opacity: 0.5 }}
                        content={({ active, payload, label }) => {
                            const value = payload?.[0]?.value;

                            if (!active || typeof value !== 'number') {
                                return null;
                            }

                            return (
                                <div className="rounded-md border bg-popover px-3 py-2 text-sm text-popover-foreground shadow-md">
                                    <p className="font-medium">{label}</p>
                                    <p className="text-muted-foreground">
                                        {valueLabel}:{' '}
                                        <span className="font-medium text-foreground tabular-nums">
                                            {formatValue(value)}
                                        </span>
                                    </p>
                                </div>
                            );
                        }}
                    />
                    {threshold !== undefined && (
                        <ReferenceLine
                            {...(horizontal
                                ? { x: threshold }
                                : { y: threshold })}
                            stroke="var(--muted-foreground)"
                            strokeDasharray="4 4"
                            label={{
                                value: `${threshold}% threshold`,
                                position: horizontal ? 'top' : 'insideTopRight',
                                fill: 'var(--muted-foreground)',
                                fontSize: 11,
                            }}
                        />
                    )}
                    <Bar
                        dataKey={valueKey}
                        name={valueLabel}
                        fill="var(--chart-1)"
                        radius={horizontal ? [0, 4, 4, 0] : [4, 4, 0, 0]}
                        maxBarSize={40}
                    />
                </BarChart>
            </ResponsiveContainer>
        </div>
    );
}
