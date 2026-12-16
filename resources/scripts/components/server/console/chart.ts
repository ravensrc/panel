import {
    Chart as ChartJS,
    ChartData,
    ChartDataset,
    ChartOptions,
    Filler,
    LinearScale,
    LineElement,
    PointElement,
} from 'chart.js';
import { useState } from 'react';
import { deepmerge } from 'deepmerge-ts';

import { hexToRgba } from '@/lib/helpers';

ChartJS.register(LineElement, PointElement, Filler, LinearScale);

const options: ChartOptions<'line'> = {
    responsive: true,
    animation: false,
    plugins: {
        legend: { display: false },
        title: { display: false },
        tooltip: { enabled: false },
    },
    layout: {
        padding: 0,
    },
    scales: {
        x: {
            min: 0,
            max: 19,
            type: 'linear',
            grid: {
                display: false,
                drawBorder: false,
            },
            ticks: {
                display: false,
            },
        },
        y: {
            min: 0,
            type: 'linear',
            grid: {
                display: true,
                color: 'rgba(128,128,138,0.22)',
                drawBorder: false,
            },
            ticks: {
                display: true,
                count: 3,
                color: '#86868f',
                font: {
                    family: '"Geist Variable",sans-serif',
                    size: 11,
                    weight: '400',
                },
            },
        },
    },
    elements: {
        point: {
            radius: 1.5,
        },
        line: {
            tension: 0.15,
        },
    },
};

function getOptions(opts?: ChartOptions<'line'> | undefined): ChartOptions<'line'> {
    return deepmerge(options, opts || {});
}

type ChartDatasetCallback = (value: ChartDataset<'line'>, index: number) => ChartDataset<'line'>;

function getEmptyData(label: string, sets = 1, callback?: ChartDatasetCallback | undefined): ChartData<'line'> {
    const next = callback || ((value) => value);

    return {
        labels: Array(20)
            .fill(0)
            .map((_, index) => index),
        datasets: Array(sets)
            .fill(0)
            .map((_, index) =>
                next(
                    {
                        fill: true,
                        label,
                        data: Array(20).fill(null),
                        borderColor: '#82828e',
                        backgroundColor: hexToRgba('#898996', 0.15),
                    },
                    index
                )
            ),
    };
}

interface UseChartOptions {
    sets: number;
    options?: ChartOptions<'line'> | number | undefined;
    callback?: ChartDatasetCallback | undefined;
}

function useChart(label: string, opts?: UseChartOptions) {
    const options = getOptions(
        typeof opts?.options === 'number' ? { scales: { y: { min: 0, suggestedMax: opts.options } } } : opts?.options
    );
    const [data, setData] = useState(() => getEmptyData(label, opts?.sets || 1, opts?.callback));

    const push = (items: number | null | (number | null)[]) =>
        setData((state) => ({
            ...state,
            datasets: (Array.isArray(items) ? items : [items]).map((item, index) => ({
                ...state.datasets[index],
                data: state.datasets[index].data
                    .slice(1)
                    .concat(typeof item === 'number' ? Number(item.toFixed(2)) : item),
            })),
        }));

    const clear = () =>
        setData((state) => ({
            ...state,
            datasets: state.datasets.map((value) => ({
                ...value,
                data: Array(20).fill(null),
            })),
        }));

    return { props: { data, options }, push, clear };
}

function useChartTickLabel(label: string, max: number, tickLabel: string, roundTo?: number) {
    return useChart(label, {
        sets: 1,
        options: {
            scales: {
                y: {
                    suggestedMax: max,
                    ticks: {
                        callback(value) {
                            return `${roundTo ? Number(value).toFixed(roundTo) : value}${tickLabel}`;
                        },
                    },
                },
            },
        },
    });
}

export { useChart, useChartTickLabel, getOptions, getEmptyData };
