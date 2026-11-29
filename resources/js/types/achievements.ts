/** An achievement as the server sends it: never its rule or holders */
export interface AchievementSummary {
    /** Null for a masked secret: its id would tell who else holds it */
    id: string | null;
    name: string;
    description: string;
    /** One of the core's badge icons (`ProfileBadgeIcons::NAMES`) */
    icon: string;
    /** One of the core's badge colours (`ProfileBadgeColour`) */
    colour: string;
    /** https image of Cloudinary, square, or null: draw the icon */
    imageUrl: string | null;
    /** A secret one the viewer does not hold: «Logro secreto» with a generic look */
    masked: boolean;
    /** Can be got again each season (a calendar year); never for a masked one */
    repeats: boolean;
}

/** How far someone is: `inMonths` for a streak (months in a row) */
export interface AchievementProgress {
    value: number;
    threshold: number;
    inMonths: boolean;
}

/** An achievement the profile's owner holds (never masked: secret ones the viewer may not see are only counted) */
export interface EarnedAchievement extends AchievementSummary {
    /** ISO instant in the display zone: only the owner gets it */
    grantedAt: string | null;
    /** Display month (`YYYY-MM`): all anybody else gets, since the instant tells who played together */
    grantedMonth: string | null;
    /** Whole percent of active people holding it at last night's photo, 0 for under 1 %; null when not shown */
    rarity: number | null;
    featured: boolean;
    /** Seasons it was got in («2027»), newest first; empty when it does not repeat */
    seasons: string[];
    /** What it gives; absent while points are off */
    points?: number;
}

/** What the owner does not hold yet (only ever sent to them) */
export interface LockedAchievement extends AchievementSummary {
    progress: AchievementProgress | null;
    /** Granted by hand only: no progress to show */
    manual: boolean;
    /** The season the progress is about, for one that repeats */
    season: string | null;
}

/** The owner's own controls in the section */
export interface ShowcaseOwner {
    hidden: boolean;
    /** The ids they starred, in their order (empty: the rarest are featured) */
    chosen: string[];
    maxFeatured: number;
    updateUrl: string;
    /** «Aparecer en la clasificación»; absent while there is no leaderboard */
    leaderboard?: boolean;
}

/** A level of the scale */
export interface AchievementLevel {
    number: number;
    name: string;
}

/** The owner's totals as the viewer may see them (only while points are on): secrets masked to the viewer are not added */
export interface PointsSummary {
    total: number;
    /** The current season's points; null while seasons are off */
    season: number | null;
    seasonYear: number;
    level: (AchievementLevel & { threshold: number }) | null;
    /** Only for the owner: the level they climb to next */
    nextLevel: (AchievementLevel & { threshold: number }) | null;
    leaderboardUrl: string | null;
}

/** A row of the leaderboard: somebody the viewer may see, by their public name */
export interface LeaderboardEntry {
    rank: number;
    points: number;
    publicName: string;
    profileUrl: string;
    avatarUrl: string | null;
    level: AchievementLevel | null;
    isViewer: boolean;
}

export type LeaderboardViewerStatus =
    'listed' | 'no_points' | 'hidden' | 'opted_out' | 'no_public_name' | 'no_profile';

export interface LeaderboardPagination {
    page: number;
    lastPage: number;
    total: number;
    perPage: number;
}

/** Where the viewer stands in an achievement that repeats: only ever their own */
export interface SeasonStanding {
    /** The season going on */
    season: string;
    heldNow: boolean;
    /** Earlier seasons they got it in, newest first */
    pastSeasons: string[];
    /** This season's progress; null for a guest, while progress is off or once held */
    progress: AchievementProgress | null;
}

/** An achievement of the `/logros` page */
export interface CatalogueAchievement extends AchievementSummary {
    /** Held at some point (in any season, for one that repeats) */
    held: boolean;
    /** Whole percent at last night's photo, 0 for under 1 %; null when not shown */
    rarity: number | null;
    /** Nobody active held it at last night's photo */
    heldByNobody: boolean;
    standing: SeasonStanding | null;
    /** What it gives; null while points are off or for a masked secret */
    points?: number | null;
}

/** The account settings' «Logros» tab (`/perfil?tab=achievements`) */
export interface AccountAchievements {
    /** Others hear of the owner's rare and challenge achievements (off until turned on) */
    announceRare: boolean;
    /** The owner appears in the leaderboard (on until left) */
    inLeaderboard: boolean;
    /** The owner hides their achievements: nothing is announced then */
    hidden: boolean;
    /** Announcing is offered only while announcements are on */
    offersAnnouncements: boolean;
    /** Whether there is a leaderboard now; its choice is offered anyway, to leave it beforehand */
    leaderboardOn: boolean;
    /** Percent of active people under which an achievement is rare */
    threshold: number;
    updateUrl: string;
    /** The «Avisos» tab, where the bell's categories are chosen */
    noticesUrl: string;
}

/** Where a collective challenge is */
export type ChallengeState = 'upcoming' | 'running' | 'completed' | 'ended' | 'closed';

/** Somebody who completed a challenge, as the viewer may see them: public name and profile only */
export interface ChallengeCompleter {
    name: string;
    url: string;
    avatarUrl: string | null;
}

/** A collective challenge: totals only, never which tables or events anybody took part in */
export interface Challenge {
    id: string;
    name: string;
    description: string;
    state: ChallengeState;
    /** False while it was never counted: its 0 means nothing yet */
    counted: boolean;
    progress: number;
    target: number;
    /** What the total counts, agreed with the target («partidas») */
    unit: string;
    /** Calendar days of the association (`AAAA-MM-DD`), both included */
    startsOn: string;
    endsOn: string;
    /** The days carry their year: they are not both of the current year */
    showsYear: boolean;
    /** Its last day is over */
    ended: boolean;
    membersOnly: boolean;
    reward: AchievementSummary;
    /** People who added to it */
    contributors: number;
    /** Some of whoever got the reward, whose profile the viewer may see (only on `/logros`); how many got it is never told */
    people: ChallengeCompleter[];
    /** The viewer's own contribution; null for a guest, and for whoever is not a member in a challenge of members */
    contribution: number | null;
}

/** A recognition type (#11): its name and the core's badge icon and colour */
export interface RecognitionType {
    id: string;
    name: string;
    icon: string;
    colour: string;
}

/** Somebody the viewer may recognise for one of their games: never an account id */
export interface RecognisablePerson {
    handle: string;
    publicName: string;
    profileUrl: string;
    avatarUrl: string | null;
    /** The type already given to this person for this game, if any */
    givenTypeId: string | null;
    /** The types this person may get for their role in this game (directing, playing or both) */
    typeIds: string[];
}

/** A session or campaign the viewer took part in and may still recognise people of */
export interface RecognitionSubject {
    sourceType: string;
    subjectId: string;
    title: string;
    url: string | null;
    /** Last day it can be done (`AAAA-MM-DD`, the association's calendar) */
    closesOn: string;
    people: RecognisablePerson[];
}

/** One of the viewer's own recognitions: never which game, the month and year alone */
export interface OwnRecognition {
    id: string;
    type: RecognitionType;
    /** The other person's public name; null when they have none */
    personName: string | null;
    /** Their profile, only while the viewer may see it */
    personUrl: string | null;
    /** `AAAA-MM` */
    month: string;
}

/** How many of one type somebody received */
export interface RecognitionTotal {
    type: RecognitionType;
    count: number;
}
