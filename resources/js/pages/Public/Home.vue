<script setup lang="ts">
import CategoriesGrid from '@/Components/Public/Home/CategoriesGrid.vue';
import CtaBanner from '@/Components/Public/Home/CtaBanner.vue';
import HeroSearch from '@/Components/Public/Home/HeroSearch.vue';
import HowItWorks from '@/Components/Public/Home/HowItWorks.vue';
import LatestListings from '@/Components/Public/Home/LatestListings.vue';
import StatsBar from '@/Components/Public/Home/StatsBar.vue';
import VerifiedDirectory from '@/Components/Public/Home/VerifiedDirectory.vue';
import WhyMassah from '@/Components/Public/Home/WhyMassah.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import type { HomePageProps } from '@/types';

defineProps<HomePageProps>();
</script>

<template>
    <PublicLayout :title="metaTitle">
        <div class="bg-sand text-ink">
            <HeroSearch :governorates="governorates" :categories="categories" />
            <StatsBar :stats="stats" />
            <CategoriesGrid :categories="categories" />
            <LatestListings :listings="latestListings" />
            <VerifiedDirectory :organizations="verifiedOrganizations" />
            <HowItWorks />
            <WhyMassah />
            <CtaBanner />
        </div>
    </PublicLayout>
</template>
