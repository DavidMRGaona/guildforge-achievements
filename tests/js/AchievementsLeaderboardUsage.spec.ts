import { beforeEach, describe, expect, it, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import { trackFilter } from '@/utils/analytics';
import Leaderboard from '../../resources/js/pages/Achievements/Leaderboard.vue';
import type {
    LeaderboardEntry,
    LeaderboardViewerStatus,
} from '../../resources/js/types/achievements';

vi.mock('@/utils/analytics', () => ({ trackFilter: vi.fn() }));

const noPoints: LeaderboardViewerStatus = 'no_points';

const props = {
    entries: [] as LeaderboardEntry[],
    viewer: { entry: null, status: noPoints },
    pagination: { page: 1, lastPage: 1, total: 0, perPage: 25 },
    currentSeason: 2026,
    season: 2025,
    seasons: [2026, 2025],
    catalogueUrl: '/logros',
    leaderboardUrl: '/logros/clasificacion',
};

const global = { stubs: { HelpLink: true } };

describe('Achievements/Leaderboard usage', () => {
    beforeEach(() => {
        vi.mocked(trackFilter).mockClear();
    });

    it('reports all time as a cleared season when its link is clicked', async () => {
        const wrapper = mount(Leaderboard, { props, global });

        await wrapper.find('[data-test="all-time"]').trigger('click');

        expect(trackFilter).toHaveBeenCalledOnce();
        expect(trackFilter).toHaveBeenCalledWith('season', null);
    });

    it('reports the current season when its link is clicked', async () => {
        const wrapper = mount(Leaderboard, { props, global });

        await wrapper.find('[data-test="current-season"]').trigger('click');

        expect(trackFilter).toHaveBeenCalledOnce();
        expect(trackFilter).toHaveBeenCalledWith('season', '2026');
    });

    it('reports the season chosen in the list, and all time as cleared', async () => {
        const wrapper = mount(Leaderboard, { props, global });
        const select = wrapper.find('[data-test="season-select"]');

        await select.setValue('2026');
        await select.setValue('');

        expect(trackFilter).toHaveBeenNthCalledWith(1, 'season', '2026');
        expect(trackFilter).toHaveBeenNthCalledWith(2, 'season', null);
    });

    it('reports nothing when the link of the season already shown is clicked', async () => {
        const allTime = mount(Leaderboard, { props: { ...props, season: null }, global });
        await allTime.find('[data-test="all-time"]').trigger('click');

        const current = mount(Leaderboard, { props: { ...props, season: 2026 }, global });
        await current.find('[data-test="current-season"]').trigger('click');

        expect(trackFilter).not.toHaveBeenCalled();
    });

    it('reports nothing when the page is drawn or its props change', async () => {
        const wrapper = mount(Leaderboard, { props, global });

        await wrapper.setProps({ season: 2026 });

        expect(trackFilter).not.toHaveBeenCalled();
    });
});
