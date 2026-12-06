export type Option = {
    id: number;
    name: string;
};

export type ValueOption = {
    value: string;
    label: string;
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type Paginated<T> = {
    data: T[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
};

export type CompetencyMastery = {
    id: number;
    code: string;
    description: string;
    quarter: number;
    items: number;
    learners_assessed: number;
    mastery: number;
    mastery_level: string;
    is_least_mastered: boolean;
    learners_below: Array<{ id: number; name: string; percentage: number }>;
};
