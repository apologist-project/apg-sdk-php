<?php

namespace Apologist\Benchmarks\Types;

enum BenchmarkRunRequestReasoningEffort: string
{
    case None = "none";
    case Minimal = "minimal";
    case Low = "low";
    case Medium = "medium";
    case High = "high";
    case Xhigh = "xhigh";
    case Max = "max";
}
