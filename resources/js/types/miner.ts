export type Miner = {
    id: number;
    name: string;
    ip_address: string;
    pool_url: string;
    worker_name: string;
};

export type MinerPaginator = {
    data: Miner[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export type PoolChange = {
    id: number;
    miner_name: string;
    old_pool_url: string;
    new_pool_url: string;
    created_at: string | null;
};
