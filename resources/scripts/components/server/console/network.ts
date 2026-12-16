export interface Counters {
    tx_bytes: number;
    rx_bytes: number;
}

// Wings reports cumulative counters. Reset the baseline after a reconnect or restart.
export function networkDelta(current: Counters, previous: Counters | null): [number, number] {
    if (!previous) return [0, 0];

    return [Math.max(0, current.rx_bytes - previous.rx_bytes), Math.max(0, current.tx_bytes - previous.tx_bytes)];
}
