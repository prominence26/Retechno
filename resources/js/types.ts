export type User = {id:number; name:string; username:string; email:string; role:'buyer'|'seller'|'admin'; demo:boolean};
export type Shared = {auth:{user:User|null}; basketCount:number; simulation:boolean; demoCatalog:boolean; flash:{success?:string;error?:string}; errors:Record<string,string>};
export type Category = {id:number;name:string;slug:string};
export type Product = {
  id:number; title:string; description:string; condition:string; price:number; status:string;
  verification:string; demo:boolean; brand:string; model:string; model_identifier:string; category:string; category_slug:string;
  photos:string[]; seller:{id:number; name:string; username:string;rating:number|null};
  ram:number; storage:number; architecture:string; battery_health:number; waste:string|null; co2:string|null;
  saved:boolean; compared:boolean; conversation_count:number; created_at:string;
  conversation?:{id:number;status:string}|null;
};
export type Impact = {transactions:number; bought:number; sold:number; waste:string; co2:string};
export type ImpactDashboard = {impact:Impact; impactDemo:boolean; impactPersonal:boolean};
export type Breakdown = {direct:number;categories:ImpactRow[];months:ImpactRow[]};
export type ImpactRow = {label:string; transactions:number; waste:string; co2:string};
export type PageLink = {url:string|null; label:string; active:boolean};
export type Paginated<T> = {data:T[]; links:PageLink[] | {first:string;last:string;next:string|null;prev:string|null}; meta?:{links:PageLink[];total:number}; total?:number};
export type ListingFilters = {q?:string; category?:string; condition?:string; verification?:string; sort?:string; min_price?:string|number; max_price?:string|number};
