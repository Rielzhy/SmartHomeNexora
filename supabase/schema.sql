-- Jalankan di Supabase SQL Editor HANYA jika tabel sha_* belum ada.
create table public.sha_profiles (
  id uuid primary key references auth.users(id) on delete cascade,
  name text not null,
  email text not null,
  phone text default '',
  telegram_chat_id text default '',
  telegram_bot_token text default '',
  telegram_enabled boolean default true,
  esp_ip text default '',
  temp_limit numeric default 45,
  dist_limit numeric default 30,
  motion_armed boolean default true,
  theme text default 'terang',
  sound_enabled boolean default true,
  notif_enabled boolean default false,
  created_at timestamptz default now(),
  updated_at timestamptz default now()
);
create table public.sha_contacts (
  id bigint generated always as identity primary key,
  user_id uuid not null references auth.users(id) on delete cascade,
  name text not null,
  relation text default '',
  phone text not null,
  whatsapp_enabled boolean default true,
  created_at timestamptz default now()
);
create table public.sha_alerts (
  id bigint generated always as identity primary key,
  user_id uuid not null references auth.users(id) on delete cascade,
  status text not null,
  temperature numeric,
  humidity numeric,
  distance numeric,
  source text default 'esp',
  message text default '',
  resolved boolean default false,
  resolved_at timestamptz,
  created_at timestamptz default now()
);
create table public.sha_telegram_logs (
  id bigint generated always as identity primary key,
  user_id uuid not null references auth.users(id) on delete cascade,
  chat_id text not null,
  event_type text not null,
  message text not null,
  success boolean not null,
  response_info text default '',
  created_at timestamptz default now()
);

alter table public.sha_profiles enable row level security;
alter table public.sha_contacts enable row level security;
alter table public.sha_alerts enable row level security;
alter table public.sha_telegram_logs enable row level security;

create policy own_profile on public.sha_profiles for all to authenticated
  using (auth.uid() = id) with check (auth.uid() = id);
create policy own_contacts on public.sha_contacts for all to authenticated
  using (auth.uid() = user_id) with check (auth.uid() = user_id);
create policy own_alerts on public.sha_alerts for all to authenticated
  using (auth.uid() = user_id) with check (auth.uid() = user_id);
create policy own_logs on public.sha_telegram_logs for all to authenticated
  using (auth.uid() = user_id) with check (auth.uid() = user_id);
