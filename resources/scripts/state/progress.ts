import { action, Action } from 'easy-peasy';
export interface ProgressStore {
    pending: number;
    startContinuous: Action<ProgressStore>;
    setComplete: Action<ProgressStore>;
}
const progress: ProgressStore = {
    pending: 0,
    startContinuous: action((s) => {
        s.pending += 1;
    }),
    setComplete: action((s) => {
        s.pending = Math.max(0, s.pending - 1);
    }),
};
export default progress;
