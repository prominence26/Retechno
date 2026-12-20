import { Link } from '@inertiajs/react';
import { ArrowRight, ArrowUpRight, BadgeCheck, Cpu, Leaf, PackageOpen, Recycle, ShieldCheck, ShoppingBag, Wallet } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { CategoryGrid, ImpactSummary, Layout, Products, SectionHeading, useShared } from '@/components/common';
import { money } from '@/lib/utils';
import type { Category, ImpactDashboard, Product } from '@/types';

export default function Home({categories,featured,recent,recommended,impact,impactDemo,impactPersonal,balance}: ImpactDashboard & {categories:Category[];featured:Product[];recent:Product[];recommended:Product[];balance:number}) {
  const {auth:{user}}=useShared();
  const sell=user?.role==='seller'?'/sell/new':user?'/sell/info':'/register?role=seller';
  const assurances = [
    {icon:ShieldCheck,title:'Hardware verification',body:'Specs checked against device references'},
    {icon:Leaf,title:'Measurable green impact',body:'See the estimated impact of each device'},
    {icon:Recycle,title:'Keep tech in circulation',body:'Find refurbished devices and repair parts'},
  ];
  return <Layout>
    <section className="hero" aria-labelledby="hero-title">
      <div className="hero-art" aria-hidden="true"/>
      <div className="hero-content"><span className="hero-kicker"><BadgeCheck size={16}/> THE SECOND-HAND TECH MARKETPLACE</span>
        <h1 id="hero-title">Good tech.<br/><span>Better second life.</span></h1>
        <p>Shop refurbished devices and replacement parts with hardware checks and a clear view of their environmental impact.</p>
        <div className="hero-actions"><Button asChild size="lg"><Link href="/buy">Explore marketplace <ArrowRight size={18}/></Link></Button><Button asChild size="lg" variant="outline"><Link href={sell}>Start selling</Link></Button></div>
      </div>
    </section>
    <div className="assurance-strip" aria-label="Marketplace features">{assurances.map(({icon:Icon,title,body})=><div className="assurance" key={title}><span><Icon size={22}/></span><div><strong>{title}</strong><p>{body}</p></div></div>)}</div>

    <section className="home-section"><SectionHeading title="Shop by category" detail="Find your next device or the part that keeps yours going." link="/buy" action="Browse all"/><CategoryGrid categories={categories}/></section>

    <section className="home-section"><SectionHeading title="Featured listings" link="/buy" action="View marketplace"/><Products items={featured} empty="Verified listings will appear here as sellers publish them."/></section>

    <section className="home-section promo-grid">
      <Link href={sell} className="promo promo-sell"><span className="promo-icon"><PackageOpen size={24}/></span><h2>Sell broken parts</h2><p>Find a new home for usable electronics and repair components.</p><span className="text-link">List a part <ArrowUpRight size={17}/></span></Link>
      <Link href="/buy" className="promo promo-buy"><span className="promo-icon"><ShoppingBag size={24}/></span><h2>Buy refurbished parts</h2><p>Fix your favorite device with a compatible replacement.</p><span className="text-link">Shop the catalog <ArrowUpRight size={17}/></span></Link>
    </section>

    <div className="home-section"><ImpactSummary impact={impact} impactDemo={impactDemo} impactPersonal={impactPersonal} showLink/></div>
    {user && <section className="home-section"><div className="panel wallet-summary"><div className="inline-icon"><Wallet size={24}/><div><h2>Welcome, {user.name}</h2><p>Wallet balance (test funds) · {money(balance)}</p></div></div><Button asChild variant="outline"><Link href="/account">My account</Link></Button></div></section>}
    {recommended.length>0&&<section className="home-section"><SectionHeading title="Recommended for you" link="/buy"/><Products items={recommended}/></section>}
    {recent.length>0&&<section className="home-section"><SectionHeading title="Recently listed" link="/buy?sort=newest" action="See what’s new"/><Products items={recent}/></section>}
  </Layout>;
}
