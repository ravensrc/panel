import { networkDelta } from './network';

it('plots received bytes before transmitted bytes, matching the legend', () => {
    expect(networkDelta({ rx_bytes: 88, tx_bytes: 35 }, { rx_bytes: 10, tx_bytes: 11 })).toEqual([78, 24]);
});

it('does not show spikes on the first sample or a counter reset', () => {
    const current = { rx_bytes: 200, tx_bytes: 100 };
    expect(networkDelta(current, null)).toEqual([0, 0]);
    expect(networkDelta(current, { rx_bytes: 210, tx_bytes: 300 })).toEqual([0, 0]);
});
