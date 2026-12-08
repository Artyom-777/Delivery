```blade
@extends('admin.layouts.app')

@section('title', 'Dashboard')

@section('content')

<div class="dashboard">

    <div class="dashboard-heading">
        <h1>Dashboard</h1>
        <p>Overview of your delivery platform.</p>
    </div>

    {{-- Statistics --}}
    <div class="stats-grid">

        <div class="stat-card">
            <div class="stat-icon purple">
                <i class="fa-solid fa-utensils"></i>
            </div>
            <div>
                <p>Total Restaurants</p>
                <h2>24</h2>
                <span>↑ 12%</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon yellow">
                <i class="fa-solid fa-bag-shopping"></i>
            </div>
            <div>
                <p>Total Orders</p>
                <h2>1,286</h2>
                <span>↑ 18%</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon blue">
                <i class="fa-solid fa-users"></i>
            </div>
            <div>
                <p>Total Customers</p>
                <h2>3,482</h2>
                <span>↑ 9%</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon pink">
                <i class="fa-solid fa-motorcycle"></i>
            </div>
            <div>
                <p>Total Couriers</p>
                <h2>56</h2>
                <span>↑ 7%</span>
            </div>
        </div>

    </div>

    {{-- Dashboard bottom section --}}
    <div class="dashboard-grid">

        <section class="dashboard-panel orders-chart">
            <div class="panel-heading">
                <h2>Orders Overview</h2>
                <select>
                    <option>Last 7 Days</option>
                    <option>Last 30 Days</option>
                </select>
            </div>

            <div class="chart-placeholder">
                <div class="chart-bars">
                    @foreach([35, 50, 68, 58, 82, 80, 100] as $height)
                        <div class="chart-bar">
                            <div style="height: {{ $height }}%"></div>
                        </div>
                    @endforeach
                </div>

                <div class="chart-labels">
                    <span>Mon</span>
                    <span>Tue</span>
                    <span>Wed</span>
                    <span>Thu</span>
                    <span>Fri</span>
                    <span>Sat</span>
                    <span>Sun</span>
                </div>
            </div>
        </section>

        <section class="dashboard-panel recent-orders">
            <div class="panel-heading">
                <h2>Recent Orders</h2>
                <a href="{{ route