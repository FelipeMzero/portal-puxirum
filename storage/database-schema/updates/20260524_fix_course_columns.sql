-- Fix: Add missing columns to courses table that are used by admin/course-form.php
-- Run this SQL in phpMyAdmin or via MySQL CLI

ALTER TABLE courses
  ADD COLUMN IF NOT EXISTS type VARCHAR(50) DEFAULT 'online' AFTER level,
  ADD COLUMN IF NOT EXISTS opens_at DATETIME DEFAULT NULL AFTER featured;
